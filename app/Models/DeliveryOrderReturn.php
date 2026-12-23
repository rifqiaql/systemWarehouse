<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Schema;

class DeliveryOrderReturn extends Model
{
    public static function arrivalSchemaReady(): bool
    {
        return Schema::hasColumns('delivery_order_returns', [
            'status', 'tanggal_kirim_dari_site', 'site_arrival_notes',
        ]);
    }

    protected $table = 'delivery_order_returns';

    protected $fillable = [
        'return_number',
        'status',
        'do_out_id',
        'return_sequence',
        'destination_warehouse_id',
        'receiver_user_id',
        'sender_name',
        'tanggal_kirim_dari_site',
        'return_date',
        'site_arrival_notes',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'return_date' => 'date',
            'status' => 'string',
            'tanggal_kirim_dari_site' => 'date',
            'return_sequence' => 'integer',
        ];
    }

    public function deliveryOrderOut(): BelongsTo
    {
        return $this->belongsTo(DeliveryOrderOut::class, 'do_out_id');
    }

    public function destinationWarehouse(): BelongsTo
    {
        return $this->belongsTo(Warehouse::class, 'destination_warehouse_id');
    }

    public function receiver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'receiver_user_id');
    }

    public function consumableItems(): HasMany
    {
        return $this->hasMany(DoReturnConsumableItem::class, 'do_return_id');
    }

    public function receivingWarehouseFor(DoReturnConsumableItem $item): ?Warehouse
    {
        return $item->deliveryOrderOutItem?->warehouse
            ?? $this->deliveryOrderOut?->sourceWarehouse
            ?? $this->destinationWarehouse;
    }

    public function receivingWarehousesLabel(): string
    {
        return $this->consumableItems
            ->map(fn (DoReturnConsumableItem $item) => $this->receivingWarehouseFor($item)?->name)
            ->filter()
            ->unique()
            ->implode(', ') ?: ($this->destinationWarehouse?->name ?? 'Gudang asal belum tercatat');
    }
}
