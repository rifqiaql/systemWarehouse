<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class WarehouseTransferTool extends Model
{
    protected $table = 'warehouse_transfer_tools';

    protected $fillable = [
        'warehouse_transfer_id',
        'tool_asset_id',
    ];

    public function warehouseTransfer(): BelongsTo
    {
        return $this->belongsTo(WarehouseTransfer::class);
    }

    public function toolAsset(): BelongsTo
    {
        return $this->belongsTo(ToolAsset::class);
    }
}
