<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DoReturnConsumableItem extends Model
{
    protected $table = 'do_return_consumable_items';

    protected $fillable = [
        'do_return_id',
        'do_out_consumable_item_id',
        'item_id',
        'storage_location',
        'return_condition',
        'qty_returned',
    ];

    protected function casts(): array
    {
        return [
            'qty_returned' => 'integer',
        ];
    }

    public function deliveryOrderReturn(): BelongsTo
    {
        return $this->belongsTo(DeliveryOrderReturn::class, 'do_return_id');
    }

    public function item(): BelongsTo
    {
        return $this->belongsTo(Item::class);
    }

    public function deliveryOrderOutItem(): BelongsTo
    {
        return $this->belongsTo(DoOutConsumableItem::class, 'do_out_consumable_item_id');
    }

    protected static function booted(): void
    {
        static::creating(function (self $returnItem): void {
            $source = DoOutConsumableItem::find($returnItem->do_out_consumable_item_id);
            if ($source) {
                $returnItem->item_id = $source->item_id;
            }
        });
    }
}
