<?php

namespace App\Services;

use App\Models\DeliveryOrderOut;
use App\Models\InventoryMovement;
use App\Models\Project;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class CancelDeliveryOrderOut
{
    public function handle(DeliveryOrderOut $deliveryOrderOut, string $reason, int $userId): void
    {
        Gate::authorize('cancel', $deliveryOrderOut);

        $reason = trim($reason);
        if ($reason === '') {
            throw ValidationException::withMessages(['reason' => 'Alasan pembatalan wajib diisi.']);
        }

        DB::transaction(function () use ($deliveryOrderOut, $reason, $userId): void {
            $record = DeliveryOrderOut::query()
                ->lockForUpdate()
                ->findOrFail($deliveryOrderOut->getKey());

            if (! in_array($record->status, ['in_transit', 'dispatched'], true)) {
                throw ValidationException::withMessages([
                    'status' => 'Hanya DO dalam perjalanan (atau DO terkirim dari data lama) yang bisa dibatalkan. DO yang sudah tiba, dikembalikan, atau diselesaikan tidak dapat dibatalkan.',
                ]);
            }

            if ($record->returns()->exists()
                || $record->consumableItems()->where(fn ($query) => $query
                    ->where('qty_returned', '>', 0)
                    ->orWhere('qty_consumed', '>', 0)
                    ->orWhere('qty_lost', '>', 0))->exists()) {
                throw ValidationException::withMessages([
                    'status' => 'DO ini sudah memiliki proses return atau penyelesaian. Selesaikan lewat alur transaksi terkait, bukan pembatalan.',
                ]);
            }

            // Serialize renumbering against dispatches and other cancellations
            // for this project, then clear all canceled numbers and compact the
            // remaining DO sequence without changing any DO/history records.
            Project::query()->lockForUpdate()->findOrFail($record->project_id);

            $outMovements = InventoryMovement::query()
                ->where('reference_type', DeliveryOrderOut::class)
                ->where('reference_id', $record->getKey())
                ->where('movement_type', 'delivery_order_out')
                ->where('quantity_change', '<', 0)
                ->orderBy('id')
                ->lockForUpdate()
                ->get();

            foreach ($outMovements as $movement) {
                app(ChangeInventoryStock::class)->change(
                    (int) $movement->item_id,
                    (int) $movement->warehouse_id,
                    abs((int) $movement->quantity_change),
                    'delivery_order_cancelled',
                    (string) $movement->storage_location,
                    (string) $movement->condition,
                    $record,
                    $userId,
                    "Pembatalan {$record->do_number}: {$reason}",
                );
            }

            $record->update([
                'status' => 'cancelled',
                'project_sequence' => null,
                'closed_at' => now(),
                'closed_by_user_id' => $userId,
                'closure_notes' => "Pembatalan DO: {$reason}",
            ]);

            $activeOrders = DeliveryOrderOut::query()
                ->where('project_id', $record->project_id)
                ->where('status', '!=', 'cancelled')
                ->orderBy('project_sequence')
                ->orderBy('do_date')
                ->orderBy('created_at')
                ->orderBy('id')
                ->lockForUpdate()
                ->get();

            // Nulls are permitted by the existing unique index and avoid
            // transient collisions while compacting (for example 1, 3 -> 1, 2).
            DeliveryOrderOut::query()
                ->whereIn('id', $activeOrders->pluck('id'))
                ->update(['project_sequence' => null]);

            foreach ($activeOrders as $index => $activeOrder) {
                DeliveryOrderOut::query()
                    ->whereKey($activeOrder->getKey())
                    ->update(['project_sequence' => $index + 1]);
            }
        });
    }
}
