<?php

namespace App\Services;

use App\Models\ConsumableStock;
use App\Models\ConsumableStockAdjustment;
use App\Models\Item;
use App\Models\InventoryMovement;
use App\Models\Warehouse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class AdjustConsumableStock
{
    public function handle(int $warehouseId, int $itemId, int $userId, array $data): ConsumableStockAdjustment
    {
        return DB::transaction(function () use ($warehouseId, $itemId, $userId, $data): ConsumableStockAdjustment {
            Gate::authorize('update', Warehouse::query()->findOrFail($warehouseId));
            $userId = (int) auth()->id();
            $item = Item::query()->lockForUpdate()->findOrFail($itemId);
            $rawChange = filter_var($data['quantity_change'] ?? null, FILTER_VALIDATE_INT);
            $change = $rawChange === false ? 0 : $rawChange;
            $location = mb_strtoupper(trim((string) ($data['storage_location'] ?? '')));
            $condition = (string) ($data['condition'] ?? 'good');
            $reason = trim((string) ($data['reason'] ?? ''));
            if ($rawChange === false || $change === 0 || $reason === '' || mb_strlen($reason) > 2000
                || mb_strlen($location) > 255 || ! in_array($condition, ['good', 'damaged'], true)) {
                throw ValidationException::withMessages(['reason' => 'Isi jumlah penyesuaian dan alasan yang jelas.']);
            }

            ConsumableStock::query()->insertOrIgnore([
                'item_id' => $itemId,
                'warehouse_id' => $warehouseId,
                'storage_location' => $location,
                'condition' => $condition,
                'quantity' => 0,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            $stock = ConsumableStock::query()
                ->where('warehouse_id', $warehouseId)
                ->where('item_id', $itemId)
                ->where('storage_location', $location)
                ->where('condition', $condition)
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
            InventoryMovement::query()->create([
                'item_id' => $itemId,
                'warehouse_id' => $warehouseId,
                'storage_location' => $location,
                'condition' => $condition,
                'movement_type' => 'stock_adjustment',
                'quantity_change' => $change,
                'quantity_after' => $after,
                'reference_type' => $adjustment::class,
                'reference_id' => $adjustment->getKey(),
                'user_id' => $userId,
                'notes' => $reason,
            ]);

            return $adjustment;
        });
    }

    public function reclassify(int $warehouseId, int $itemId, int $userId, string $location, string $from, string $to, int $quantity, string $reason): void
    {
        DB::transaction(function () use ($warehouseId, $itemId, $userId, $location, $from, $to, $quantity, $reason): void {
            Gate::authorize('update', Warehouse::query()->findOrFail($warehouseId));
            $userId = (int) auth()->id();
            Item::query()->lockForUpdate()->findOrFail($itemId);
            $location = mb_strtoupper(trim($location));
            if (! in_array($from, ['good', 'damaged'], true) || ! in_array($to, ['good', 'damaged'], true)
                || $from === $to || $quantity < 1 || trim($reason) === '') {
                throw ValidationException::withMessages(['quantity_change' => 'Kondisi tujuan, jumlah, atau alasan perubahan tidak valid.']);
            }

            app(ChangeInventoryStock::class)->change($itemId, $warehouseId, -$quantity, 'condition_change', $location, $from, null, $userId, $reason);
            app(ChangeInventoryStock::class)->change($itemId, $warehouseId, $quantity, 'condition_change', $location, $to, null, $userId, $reason);
        });
    }
}
