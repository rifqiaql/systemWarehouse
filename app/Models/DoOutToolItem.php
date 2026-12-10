<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DoOutToolItem extends Model
{
    protected $table = 'do_out_tool_items';

    protected $fillable = [
        'do_out_id',
        'tool_asset_id',
        'status',
    ];

    public function deliveryOrderOut(): BelongsTo
    {
        return $this->belongsTo(DeliveryOrderOut::class, 'do_out_id');
    }

    public function toolAsset(): BelongsTo
    {
        return $this->belongsTo(ToolAsset::class);
    }
}
