<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Warehouse extends Model
{
    protected $fillable = [
        'code',
        'name',
        'type',
        'address',
    ];

    public function toolAssets(): HasMany
    {
        return $this->hasMany(ToolAsset::class, 'current_warehouse_id');
    }

    public function consumableStocks(): HasMany
    {
        return $this->hasMany(ConsumableStock::class);
    }

    public function outgoingDeliveryOrders(): HasMany
    {
        return $this->hasMany(DeliveryOrderOut::class, 'source_warehouse_id');
    }

    public function incomingReturns(): HasMany
    {
        return $this->hasMany(DeliveryOrderReturn::class, 'destination_warehouse_id');
    }

    public function outgoingTransfers(): HasMany
    {
        return $this->hasMany(WarehouseTransfer::class, 'source_warehouse_id');
    }

    public function incomingTransfers(): HasMany
    {
        return $this->hasMany(WarehouseTransfer::class, 'destination_warehouse_id');
    }
}
