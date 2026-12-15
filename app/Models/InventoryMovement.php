<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class InventoryMovement extends Model
{
    protected $fillable = [
        'item_id', 'warehouse_id', 'storage_location', 'condition', 'movement_type',
        'quantity_change', 'quantity_after', 'effective_date', 'reference_type', 'reference_id', 'user_id', 'notes',
    ];

    protected function casts(): array
    {
        return ['quantity_change' => 'integer', 'quantity_after' => 'integer', 'effective_date' => 'date'];
    }

    public function item(): BelongsTo { return $this->belongsTo(Item::class); }
    public function warehouse(): BelongsTo { return $this->belongsTo(Warehouse::class); }
    public function user(): BelongsTo { return $this->belongsTo(User::class); }
    public function reference(): MorphTo { return $this->morphTo(); }
}
