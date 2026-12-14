<?php

namespace App\Services;

use App\Models\ConsumableStock;
use App\Models\DeliveryOrderOut;
use App\Models\Project;
use App\Models\ToolAsset;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class DispatchDeliveryOrderOut
{
    public function handle(DeliveryOrderOut $deliveryOrderOut): void
    {
        DB::transaction(function () use ($deliveryOrderOut): void {
            $record = DeliveryOrderOut::query()
                ->lockForUpdate()
                ->findOrFail($deliveryOrderOut->getKey());

            if ($record->project_sequence === null) {
                $project = Project::query()->lockForUpdate()->findOrFail($record->project_id);
                $nextSequence = (DeliveryOrderOut::query()
                    ->where('project_id', $project->id)
                    ->max('project_sequence') ?? 0) + 1;

                $record->update(['project_sequence' => $nextSequence]);
            }

            $toolIds = $record->toolItems()->orderBy('tool_asset_id')->pluck('tool_asset_id');
            if ($toolIds->count() !== $toolIds->unique()->count()) {
                throw ValidationException::withMessages([
                    'toolItems' => 'Setiap unit alat hanya boleh dicantumkan satu kali dalam DO Out.',
                ]);
            }

            if ($toolIds->isEmpty() && $record->consumableItems()->doesntExist()) {
                throw ValidationException::withMessages([
                    'toolItems' => 'DO Out harus memiliki setidaknya satu alat atau material.',
                ]);
            }

            foreach ($toolIds as $toolId) {
                $asset = ToolAsset::query()->lockForUpdate()->find($toolId);
                if (! $asset || $asset->ownership_type !== 'owned' || $asset->current_status !== 'available' || $asset->current_warehouse_id != $record->source_warehouse_id) {
                    throw ValidationException::withMessages([
                        'toolItems' => 'Unit alat harus berstatus tersedia di gudang asal yang dipilih.',
                    ]);
                }

                $asset->update([
                    'current_status' => 'in_use',
                    'current_warehouse_id' => null,
                    'current_project_id' => $record->project_id,
                ]);
            }

            $quantities = $record->consumableItems()
                ->selectRaw('item_id, SUM(qty_dispatched) as total_quantity')
                ->groupBy('item_id')
                ->orderBy('item_id')
                ->get();

            foreach ($quantities as $line) {
                if ($line->total_quantity < 1) {
                    throw ValidationException::withMessages([
                        'consumableItems' => 'Jumlah material yang dikirim harus lebih besar dari nol.',
                    ]);
                }

                $stock = ConsumableStock::query()
                    ->where('warehouse_id', $record->source_warehouse_id)
                    ->where('item_id', $line->item_id)
                    ->lockForUpdate()
                    ->first();

                if (! $stock || $stock->quantity < $line->total_quantity) {
                    throw ValidationException::withMessages([
                        'consumableItems' => 'Stok gudang asal tidak mencukupi untuk salah satu material.',
                    ]);
                }

                $stock->decrement('quantity', $line->total_quantity);
            }
        });
    }
}
