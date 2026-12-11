<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ToolAssetInspection extends Model
{
    protected $fillable = [
        'tool_asset_id',
        'warehouse_id',
        'inspector_user_id',
        'inspection_date',
        'previous_status',
        'new_status',
        'previous_condition_note',
        'findings',
    ];

    protected function casts(): array
    {
        return [
            'inspection_date' => 'date',
        ];
    }

    public function toolAsset(): BelongsTo
    {
        return $this->belongsTo(ToolAsset::class);
    }

    public function warehouse(): BelongsTo
    {
        return $this->belongsTo(Warehouse::class);
    }

    public function inspector(): BelongsTo
    {
        return $this->belongsTo(User::class, 'inspector_user_id');
    }
}
