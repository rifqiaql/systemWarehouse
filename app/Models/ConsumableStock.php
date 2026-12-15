<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ConsumableStock extends Model
{
    protected $fillable = [
        'item_id',
        'warehouse_id',
        'storage_location',
        'condition',
        'quantity',
    ];

    protected function casts(): array
    {
        return [
            'quantity' => 'integer',
        ];
    }

    public function item(): BelongsTo
    {
        return $this->belongsTo(Item::class);
    }

    public function warehouse(): BelongsTo
    {
        return $this->belongsTo(Warehouse::class);
    }

    public function adjustments(): HasMany
    {
        return $this->hasMany(ConsumableStockAdjustment::class)->latest();
    }

    public function movements(): HasMany
    {
        return $this->hasMany(InventoryMovement::class, 'item_id', 'item_id')
            ->where('warehouse_id', $this->warehouse_id)
            ->where('storage_location', $this->storage_location)
            ->where('condition', $this->condition);
    }
}
