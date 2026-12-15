<?php

namespace App\Services;

use App\Models\ConsumableStock;
use App\Models\InventoryMovement;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ChangeInventoryStock
{
    public function change(
        int $itemId,
        int $warehouseId,
        int $quantityChange,
        string $movementType,
        string $location = '',
        string $condition = 'good',
        ?Model $reference = null,
        ?int $userId = null,
        ?string $notes = null,
    ): ConsumableStock {
        if ($quantityChange === 0 || ! in_array($condition, ['good', 'damaged'], true)) {
            throw ValidationException::withMessages(['stock' => 'Perubahan jumlah atau kondisi stok tidak valid.']);
        }

        $location = mb_strtoupper(trim($location));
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
            ->where('item_id', $itemId)
            ->where('warehouse_id', $warehouseId)
            ->where('storage_location', $location)
            ->where('condition', $condition)
            ->lockForUpdate()
            ->firstOrFail();

        $after = $stock->quantity + $quantityChange;
        if ($after < 0) {
            throw ValidationException::withMessages(['stock' => 'Stok pada gudang dan lokasi terpilih tidak mencukupi.']);
        }

        $stock->update(['quantity' => $after]);
        InventoryMovement::query()->create([
            'item_id' => $itemId,
            'warehouse_id' => $warehouseId,
            'storage_location' => $location,
            'condition' => $condition,
            'movement_type' => $movementType,
            'quantity_change' => $quantityChange,
            'quantity_after' => $after,
            'reference_type' => $reference ? $reference::class : null,
            'reference_id' => $reference?->getKey(),
            'user_id' => $userId,
            'notes' => $notes,
        ]);

        return $stock;
    }
}
