<?php

namespace App\Services;

use App\Models\ConsumableStock;
use App\Models\ConsumableStockAdjustment;
use App\Models\Item;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class AdjustConsumableStock
{
    public function handle(int $warehouseId, int $itemId, int $userId, array $data): ConsumableStockAdjustment
    {
        return DB::transaction(function () use ($warehouseId, $itemId, $userId, $data): ConsumableStockAdjustment {
            $item = Item::query()->lockForUpdate()->findOrFail($itemId);
            if ($item->type !== 'consumable') {
                throw ValidationException::withMessages(['item_id' => 'Penyesuaian manual hanya berlaku untuk item consumable.']);
            }

            $change = (int) ($data['quantity_change'] ?? 0);
            $reason = trim((string) ($data['reason'] ?? ''));
            if ($change === 0 || $reason === '') {
                throw ValidationException::withMessages(['reason' => 'Isi jumlah penyesuaian dan alasan yang jelas.']);
            }

            ConsumableStock::query()->insertOrIgnore([
                'item_id' => $itemId,
                'warehouse_id' => $warehouseId,
                'quantity' => 0,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            $stock = ConsumableStock::query()
                ->where('warehouse_id', $warehouseId)
                ->where('item_id', $itemId)
                ->lockForUpdate()
                ->firstOrFail();

            $after = $stock->quantity + $change;
            if ($after < 0) {
                throw ValidationException::withMessages(['quantity_change' => 'Penyesuaian tidak boleh membuat stok menjadi negatif.']);
            }

            $adjustment = ConsumableStockAdjustment::query()->create([
                'consumable_stock_id' => $stock->id,
                'user_id' => $userId,
                'quantity_before' => $stock->quantity,
                'quantity_change' => $change,
                'quantity_after' => $after,
                'reason' => $reason,
            ]);

            $stock->update(['quantity' => $after]);

            return $adjustment;
        });
    }
}
