<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DoReturnToolItem extends Model
{
    protected $table = 'do_return_tool_items';

    protected $fillable = [
        'do_return_id',
        'do_out_tool_item_id',
        'tool_asset_id',
        'return_condition',
        'condition_note',
    ];

    public function deliveryOrderReturn(): BelongsTo
    {
        return $this->belongsTo(DeliveryOrderReturn::class, 'do_return_id');
    }

    public function toolAsset(): BelongsTo
    {
        return $this->belongsTo(ToolAsset::class);
    }

    public function deliveryOrderOutItem(): BelongsTo
    {
        return $this->belongsTo(DoOutToolItem::class, 'do_out_tool_item_id');
    }

    protected static function booted(): void
    {
        static::creating(function (self $returnItem): void {
            $source = DoOutToolItem::find($returnItem->do_out_tool_item_id);
            if ($source) {
                $returnItem->tool_asset_id = $source->tool_asset_id;
            }
        });
    }
}
