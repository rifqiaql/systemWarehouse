<?php

namespace App\Services;

use App\Models\DeliveryOrderOut;
use App\Models\DeliveryOrderReturn;
use App\Models\DoOutConsumableItem;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class ProcessDeliveryOrderReturn
{
    public function handle(DeliveryOrderReturn $deliveryOrderReturn): void
    {
        Gate::authorize('create', DeliveryOrderReturn::class);

        DB::transaction(function () use ($deliveryOrderReturn): void {
            $record = DeliveryOrderReturn::query()
                ->lockForUpdate()
                ->findOrFail($deliveryOrderReturn->getKey());

            $doOut = DeliveryOrderOut::query()
                ->lockForUpdate()
                ->findOrFail($record->do_out_id);

            if (! in_array($doOut->status, ['arrived', 'dispatched', 'partially_returned'], true)) {
                throw ValidationException::withMessages(['do_out_id' => 'DO Out ini sudah selesai dan tidak menerima transaksi return baru.']);
            }

            if ($record->return_sequence === null) {
                $nextSequence = (DeliveryOrderReturn::query()
                    ->where('do_out_id', $doOut->id)
                    ->max('return_sequence') ?? 0) + 1;

                $record->update(['return_sequence' => $nextSequence]);
            }

            $consumableLines = $record->consumableItems()->get();
            if ($consumableLines->isEmpty()) {
                throw ValidationException::withMessages([
                    'consumableItems' => 'DO Return harus memiliki setidaknya satu item yang dikembalikan.',
                ]);
            }

            $totals = $consumableLines->groupBy(fn ($line) => $line->do_out_consumable_item_id . '|' . $line->return_condition . '|' . $line->storage_location);
            foreach ($totals as $groupKey => $lines) {
                [$outLineId, $condition, $location] = explode('|', $groupKey, 3);
                $quantity = $lines->sum('qty_returned');
                $outLine = DoOutConsumableItem::query()
                    ->where('do_out_id', $doOut->id)
                    ->lockForUpdate()
                    ->find($outLineId);

                if (! $outLine || $quantity < 1 || ($outLine->qty_returned + $quantity) > $outLine->qty_dispatched) {
                    throw ValidationException::withMessages([
                        'consumableItems' => 'Jumlah kembali melebihi sisa item yang dikirim pada DO Out.',
                    ]);
                }

                $outLine->increment('qty_returned', $quantity);
                if (! in_array($condition, ['good', 'damaged'], true)) {
                    throw ValidationException::withMessages(['consumableItems' => 'Kondisi barang kembali tidak valid.']);
                }
                // Restore stock to the original source warehouse recorded on the DO Out line,
                // falling back to the return's destination warehouse only for legacy records
                // created before line-level warehouse tracking was introduced.
                $restoreWarehouseId = (int) ($outLine->warehouse_id ?? $record->destination_warehouse_id);

                app(ChangeInventoryStock::class)->change(
                    (int) $outLine->item_id,
                    $restoreWarehouseId,
                    (int) $quantity,
                    'delivery_order_return',
                    $location,
                    $condition,
                    $record,
                    auth()->id(),
                    "Pengembalian {$record->return_number}",
                );
            }

            $hasOutstandingConsumables = DoOutConsumableItem::query()
                ->where('do_out_id', $doOut->id)
                ->whereColumn('qty_returned', '<', 'qty_dispatched')
                ->exists();

            $isResolved = ! $hasOutstandingConsumables;

            $doOut->update([
                'status' => ! $isResolved
                    ? 'partially_returned'
                    : 'fully_returned',
            ]);
        });
    }
}
