<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class DeliveryOrderOut extends Model
{
    protected $table = 'delivery_orders_out';

    protected $fillable = [
        'do_number',
        'source_warehouse_id',
        'project_id',
        'project_sequence',
        'delivery_location',
        'dispatcher_user_id',
        'recipient_name',
        'do_date',
        'status',
        'notes',
        'closed_at',
        'closed_by_user_id',
        'closure_notes',
    ];

    protected function casts(): array
    {
        return [
            'do_date' => 'date',
            'project_sequence' => 'integer',
            'closed_at' => 'datetime',
        ];
    }

    public function sourceWarehouse(): BelongsTo
    {
        return $this->belongsTo(Warehouse::class, 'source_warehouse_id');
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    public function dispatcher(): BelongsTo
    {
        return $this->belongsTo(User::class, 'dispatcher_user_id');
    }

    public function closedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'closed_by_user_id');
    }

    public function toolItems(): HasMany
    {
        return $this->hasMany(DoOutToolItem::class, 'do_out_id');
    }

    public function consumableItems(): HasMany
    {
        return $this->hasMany(DoOutConsumableItem::class, 'do_out_id');
    }

    public function returns(): HasMany
    {
        return $this->hasMany(DeliveryOrderReturn::class, 'do_out_id');
    }
}
