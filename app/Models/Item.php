<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;

class Item extends Model
{
    protected $fillable = [
        'item_code',
        'name',
        'type',
        'unit',
        'minimum_stock',
        'description',
    ];

    protected function casts(): array
    {
        return [
            'minimum_stock' => 'integer',
        ];
    }

    public function consumableStocks(): HasMany
    {
        return $this->hasMany(ConsumableStock::class);
    }

    public function toolAssets(): HasMany
    {
        return $this->hasMany(ToolAsset::class);
    }

    public function ownedToolAssets(): HasMany
    {
        return $this->toolAssets()->where('ownership_type', 'owned');
    }

    public function doOutConsumableItems(): HasMany
    {
        return $this->hasMany(DoOutConsumableItem::class);
    }

    public function hasOperationalRecords(): bool
    {
        return $this->consumableStocks()->exists()
            || $this->toolAssets()->exists()
            || $this->doOutConsumableItems()->exists()
            || DB::table('goods_receipt_consumable_items')->where('item_id', $this->id)->exists()
            || DB::table('goods_receipt_tool_items')->where('item_id', $this->id)->exists()
            || DB::table('warehouse_transfer_consumables')->where('item_id', $this->id)->exists();
    }

    /**
     * Get total available stock based on item type.
     */
    public function getTotalStockAttribute(): int
    {
        if ($this->type === 'tool') {
            return $this->toolAssets()
                ->where('ownership_type', 'owned')
                ->where('current_status', 'available')
                ->count();
        }

        return $this->consumableStocks()->sum('quantity');
    }

    /**
     * Check if stock is below minimum.
     */
    public function getIsLowStockAttribute(): bool
    {
        return $this->total_stock < $this->minimum_stock;
    }
}
