<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class GoodsReceiptConsumableItem extends Model
{
    protected $fillable = ['goods_receipt_id', 'item_id', 'storage_location', 'condition', 'qty_received'];

    protected function casts(): array
    {
        return ['qty_received' => 'integer'];
    }

    public function goodsReceipt(): BelongsTo
    {
        return $this->belongsTo(GoodsReceipt::class);
    }

    public function item(): BelongsTo
    {
        return $this->belongsTo(Item::class);
    }
}
