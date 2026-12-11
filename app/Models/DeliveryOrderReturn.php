<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class DeliveryOrderReturn extends Model
{
    protected $table = 'delivery_order_returns';

    protected $fillable = [
        'return_number',
        'do_out_id',
        'return_sequence',
        'destination_warehouse_id',
        'receiver_user_id',
        'sender_name',
        'return_date',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'return_date' => 'date',
            'return_sequence' => 'integer',
        ];
    }

    public function deliveryOrderOut(): BelongsTo
    {
        return $this->belongsTo(DeliveryOrderOut::class, 'do_out_id');
    }

    public function destinationWarehouse(): BelongsTo
    {
        return $this->belongsTo(Warehouse::class, 'destination_warehouse_id');
    }

    public function receiver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'receiver_user_id');
    }

    public function toolItems(): HasMany
    {
        return $this->hasMany(DoReturnToolItem::class, 'do_return_id');
    }

    public function consumableItems(): HasMany
    {
        return $this->hasMany(DoReturnConsumableItem::class, 'do_return_id');
    }
}
