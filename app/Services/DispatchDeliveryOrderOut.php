<?php

namespace App\Services;

use App\Models\DeliveryOrderOut;
use App\Models\Project;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class DispatchDeliveryOrderOut
{
    public function handle(DeliveryOrderOut $deliveryOrderOut): void
    {
        Gate::authorize('create', DeliveryOrderOut::class);

        DB::transaction(function () use ($deliveryOrderOut): void {
            $record = DeliveryOrderOut::query()
                ->lockForUpdate()
                ->findOrFail($deliveryOrderOut->getKey());

            if ($record->project_sequence === null) {
                $project = Project::query()->lockForUpdate()->findOrFail($record->project_id);
                $nextSequence = (DeliveryOrderOut::query()
                    ->where('project_id', $project->id)
                    ->where('status', '!=', 'cancelled')
                    ->max('project_sequence') ?? 0) + 1;

                $record->update(['project_sequence' => $nextSequence]);
            }

            if ($record->consumableItems()->doesntExist()) {
                throw ValidationException::withMessages([
                    'consumableItems' => 'DO Out harus memiliki setidaknya satu baris barang.',
                ]);
            }

            $lines = $record->consumableItems()->orderBy('item_id')->orderBy('storage_location')->get();
            foreach ($lines as $line) {
                $warehouseId = (int) ($line->warehouse_id ?? $record->source_warehouse_id ?? 0);
                if ($warehouseId < 1) {
                    throw ValidationException::withMessages([
                        'consumableItems' => 'Setiap barang wajib memiliki gudang sumber.',
                    ]);
                }

                if ($line->qty_dispatched < 1) {
                    throw ValidationException::withMessages([
                        'consumableItems' => 'Jumlah barang yang dikirim harus lebih besar dari nol.',
                    ]);
                }

                app(ChangeInventoryStock::class)->change(
                    (int) $line->item_id,
                    $warehouseId,
                    -((int) $line->qty_dispatched),
                    'delivery_order_out',
                    (string) ($line->storage_location ?? ''),
                    'good',
                    $record,
                    auth()->id(),
                    "Pengeluaran {$record->do_number}",
                );
            }

            if ($record->source_warehouse_id === null && $lines->isNotEmpty()) {
                $record->update(['source_warehouse_id' => $lines->first()->warehouse_id]);
            }

            // Dispatch means the goods left the warehouse; site arrival is a
            // separate confirmation recorded by ConfirmDeliveryOrderOutArrival.
            $record->update(['status' => 'in_transit']);
        });
    }
}
