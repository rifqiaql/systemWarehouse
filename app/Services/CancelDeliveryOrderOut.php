<?php

namespace App\Services;

use App\Models\DeliveryOrderOut;
use App\Models\InventoryMovement;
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
                'closed_at' => now(),
                'closed_by_user_id' => $userId,
                'closure_notes' => "Pembatalan DO: {$reason}",
            ]);
        });
    }
}
