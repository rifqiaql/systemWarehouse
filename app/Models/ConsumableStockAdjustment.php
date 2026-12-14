<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ConsumableStockAdjustment extends Model
{
    protected $fillable = [
        'consumable_stock_id',
        'user_id',
        'quantity_before',
        'quantity_change',
        'quantity_after',
        'reason',
    ];

    public function stock(): BelongsTo
    {
        return $this->belongsTo(ConsumableStock::class, 'consumable_stock_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
