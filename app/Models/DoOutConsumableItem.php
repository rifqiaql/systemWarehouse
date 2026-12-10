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
        'qty_dispatched',
        'qty_returned',
    ];

    protected function casts(): array
    {
        return [
            'qty_dispatched' => 'integer',
            'qty_returned' => 'integer',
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
}
