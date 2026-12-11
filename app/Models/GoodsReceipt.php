<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class GoodsReceipt extends Model
{
    protected $fillable = [
        'receipt_number',
        'warehouse_id',
        'received_by_user_id',
        'received_at',
        'supplier_name',
        'supplier_reference',
        'notes',
    ];

    protected function casts(): array
    {
        return ['received_at' => 'date'];
    }

    public function warehouse(): BelongsTo
    {
        return $this->belongsTo(Warehouse::class);
    }

    public function receiver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'received_by_user_id');
    }

    public function consumableItems(): HasMany
    {
        return $this->hasMany(GoodsReceiptConsumableItem::class);
    }

    public function toolItems(): HasMany
    {
        return $this->hasMany(GoodsReceiptToolItem::class);
    }
}
