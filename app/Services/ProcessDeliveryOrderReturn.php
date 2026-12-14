<?php

namespace App\Services;

use App\Models\ConsumableStock;
use App\Models\DeliveryOrderOut;
use App\Models\DeliveryOrderReturn;
use App\Models\DoOutConsumableItem;
use App\Models\DoOutToolItem;
use App\Models\ToolAsset;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ProcessDeliveryOrderReturn
{
    public function handle(DeliveryOrderReturn $deliveryOrderReturn): void
    {
        DB::transaction(function () use ($deliveryOrderReturn): void {
            $record = DeliveryOrderReturn::query()
                ->lockForUpdate()
                ->findOrFail($deliveryOrderReturn->getKey());

            $doOut = DeliveryOrderOut::query()
                ->lockForUpdate()
                ->findOrFail($record->do_out_id);

            if ($record->return_sequence === null) {
                $nextSequence = (DeliveryOrderReturn::query()
                    ->where('do_out_id', $doOut->id)
                    ->max('return_sequence') ?? 0) + 1;

                $record->update(['return_sequence' => $nextSequence]);
            }

            $toolLines = $record->toolItems()->get();
            $consumableLines = $record->consumableItems()->get();
            if ($toolLines->isEmpty() && $consumableLines->isEmpty()) {
                throw ValidationException::withMessages([
                    'toolItems' => 'DO Return harus memiliki setidaknya satu item yang dikembalikan.',
                ]);
            }

            if ($toolLines->pluck('do_out_tool_item_id')->duplicates()->isNotEmpty()
                || $consumableLines->pluck('do_out_consumable_item_id')->duplicates()->isNotEmpty()) {
                throw ValidationException::withMessages([
                    'toolItems' => 'Detail DO Out yang sama tidak boleh dicantumkan lebih dari satu kali dalam satu return.',
                ]);
            }

            foreach ($toolLines as $returnLine) {
                $outLine = DoOutToolItem::query()
                    ->where('do_out_id', $doOut->id)
                    ->lockForUpdate()
                    ->find($returnLine->do_out_tool_item_id);

                if (! $outLine || $outLine->status !== 'on_site'
                    || (int) $outLine->tool_asset_id !== (int) $returnLine->tool_asset_id) {
                    throw ValidationException::withMessages([
                        'toolItems' => 'Alat yang dikembalikan harus berasal dari DO Out ini dan masih tercatat berada di lokasi proyek.',
                    ]);
                }

                $asset = ToolAsset::query()->lockForUpdate()->findOrFail($outLine->tool_asset_id);
                $outLine->update(['status' => $returnLine->return_condition === 'lost' ? 'lost_damaged' : 'returned']);

                $asset->update(match ($returnLine->return_condition) {
                    'good' => [
                        'current_status' => 'available',
                        'current_warehouse_id' => $record->destination_warehouse_id,
                        'current_project_id' => null,
                        'condition_note' => $returnLine->condition_note ?: $asset->condition_note,
                    ],
                    'maintenance' => [
                        'current_status' => 'maintenance',
                        'current_warehouse_id' => $record->destination_warehouse_id,
                        'current_project_id' => null,
                        'condition_note' => $returnLine->condition_note ?: 'Perlu perbaikan setelah kembali dari proyek',
                    ],
                    'lost' => [
                        'current_status' => 'lost',
                        'current_warehouse_id' => null,
                        'condition_note' => $returnLine->condition_note ?: 'Hilang di lokasi proyek',
                    ],
                    default => throw ValidationException::withMessages([
                        'toolItems' => 'Kondisi alat yang dikembalikan tidak valid.',
                    ]),
                });
            }

            $totals = $consumableLines->groupBy('do_out_consumable_item_id')
                ->map(fn ($lines) => $lines->sum('qty_returned'))
                ->sortKeys();

            foreach ($totals as $outLineId => $quantity) {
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

                ConsumableStock::query()->insertOrIgnore([
                    'item_id' => $outLine->item_id,
                    'warehouse_id' => $record->destination_warehouse_id,
                    'quantity' => 0,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);

                $stock = ConsumableStock::query()
                    ->where('warehouse_id', $record->destination_warehouse_id)
                    ->where('item_id', $outLine->item_id)
                    ->lockForUpdate()
                    ->firstOrFail();
                $stock->increment('quantity', $quantity);
            }

            $hasOutstandingTools = DoOutToolItem::query()
                ->where('do_out_id', $doOut->id)
                ->where('status', 'on_site')
                ->exists();
            $hasOutstandingConsumables = DoOutConsumableItem::query()
                ->where('do_out_id', $doOut->id)
                ->whereColumn('qty_returned', '<', 'qty_dispatched')
                ->exists();

            $hasLostTools = DoOutToolItem::query()
                ->where('do_out_id', $doOut->id)
                ->where('status', 'lost_damaged')
                ->exists();

            $isResolved = ! $hasOutstandingTools && ! $hasOutstandingConsumables;

            $doOut->update([
                'status' => ! $isResolved
                    ? 'partially_returned'
                    : ($hasLostTools ? 'closed' : 'fully_returned'),
                'closed_at' => $isResolved && $hasLostTools ? now() : $doOut->closed_at,
                'closed_by_user_id' => $isResolved && $hasLostTools ? $record->receiver_user_id : $doOut->closed_by_user_id,
                'closure_notes' => $isResolved && $hasLostTools
                    ? 'Diselesaikan dengan alat hilang yang dicatat pada transaksi DO Return.'
                    : $doOut->closure_notes,
            ]);
        });
    }
}
