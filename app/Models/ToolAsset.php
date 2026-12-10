<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ToolAsset extends Model
{
    protected $fillable = [
        'item_id',
        'current_warehouse_id',
        'asset_tag',
        'serial_number',
        'ownership_type',
        'rental_end_date',
        'current_status',
        'condition_note',
    ];

    protected function casts(): array
    {
        return [
            'rental_end_date' => 'date',
        ];
    }

    public function item(): BelongsTo
    {
        return $this->belongsTo(Item::class);
    }

    public function currentWarehouse(): BelongsTo
    {
        return $this->belongsTo(Warehouse::class, 'current_warehouse_id');
    }

}
