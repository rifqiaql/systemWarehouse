<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DoOutConsumableItem extends Model
{
    protected $table = 'do_out_consumable_items';

    protected $fillable = [
        'do_out_id',
        'item_id',
        'warehouse_id',
        'storage_location',
        'qty_dispatched',
        'qty_returned',
        'qty_consumed',
        'qty_lost',
    ];

    protected function casts(): array
    {
        return [
            'qty_dispatched' => 'integer',
            'qty_returned' => 'integer',
            'qty_consumed' => 'integer',
            'qty_lost' => 'integer',
        ];
    }

    public function deliveryOrderOut(): BelongsTo
    {
        return $this->belongsTo(DeliveryOrderOut::class, 'do_out_id');
    }

    public function item(): BelongsTo
    {
        return $this->belongsTo(Item::class);
    }

    public function warehouse(): BelongsTo
    {
        return $this->belongsTo(Warehouse::class);
    }
}
