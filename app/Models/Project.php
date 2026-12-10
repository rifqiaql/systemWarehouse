<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Project extends Model
{
    protected $fillable = [
        'client_id',
        'project_code',
        'name',
        'location',
        'year',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'year' => 'integer',
        ];
    }

    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }

    public function deliveryOrdersOut(): HasMany
    {
        return $this->hasMany(DeliveryOrderOut::class);
    }

    public function doOutToolItems(): \Illuminate\Database\Eloquent\Relations\HasManyThrough
    {
        return $this->hasManyThrough(DoOutToolItem::class, DeliveryOrderOut::class, 'project_id', 'do_out_id');
    }

    public function doOutConsumableItems(): \Illuminate\Database\Eloquent\Relations\HasManyThrough
    {
        return $this->hasManyThrough(DoOutConsumableItem::class, DeliveryOrderOut::class, 'project_id', 'do_out_id');
    }
}
