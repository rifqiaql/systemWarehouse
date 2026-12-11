<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class GoodsReceiptToolItem extends Model
{
    protected $fillable = ['goods_receipt_id', 'item_id', 'tool_asset_id'];

    public function goodsReceipt(): BelongsTo
    {
        return $this->belongsTo(GoodsReceipt::class);
    }

    public function item(): BelongsTo
    {
        return $this->belongsTo(Item::class);
    }

    public function toolAsset(): BelongsTo
    {
        return $this->belongsTo(ToolAsset::class);
    }
}
