<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ToolAsset extends Model
{
    protected $fillable = [
        'item_id',
        'current_warehouse_id',
        'current_project_id',
        'asset_tag',
        'serial_number',
        'ownership_type',
        'current_status',
        'condition_note',
    ];

    public function item(): BelongsTo
    {
        return $this->belongsTo(Item::class);
    }

    public function currentWarehouse(): BelongsTo
    {
        return $this->belongsTo(Warehouse::class, 'current_warehouse_id');
    }

    public function currentProject(): BelongsTo
    {
        return $this->belongsTo(Project::class, 'current_project_id');
    }

    public function inspections(): HasMany
    {
        return $this->hasMany(ToolAssetInspection::class)
            ->orderByDesc('inspection_date')
            ->orderByDesc('id');
    }

}
