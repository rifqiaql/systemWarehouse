<?php

namespace App\Filament\Resources\DeliveryOrderOuts\Pages;

use App\Filament\Resources\DeliveryOrderOuts\DeliveryOrderOutResource;
use App\Models\ConsumableStock;
use App\Services\DispatchDeliveryOrderOut as DispatchDeliveryOrderOutService;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Validation\ValidationException;

class CreateDeliveryOrderOut extends CreateRecord
{
    protected static string $resource = DeliveryOrderOutResource::class;

    protected static bool $canCreateAnother = false;

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }

    protected function beforeCreate(): void
    {
        $requested = [];

        foreach ($this->data['consumableItems'] ?? [] as $key => $line) {
            $itemId = (int) ($line['item_id'] ?? 0);
            $warehouseId = (int) ($line['warehouse_id'] ?? 0);
            $location = mb_strtoupper(trim((string) ($line['storage_location'] ?? '')));
            $quantity = (int) ($line['qty_dispatched'] ?? 0);

            if ($itemId < 1 || $warehouseId < 1 || $quantity < 1) {
                continue;
            }

            $stock = ConsumableStock::query()
                ->where('item_id', $itemId)
                ->where('warehouse_id', $warehouseId)
                ->where('storage_location', $location)
                ->where('condition', 'good')
                ->first();

            if (! $stock || $stock->quantity < 1) {
                throw ValidationException::withMessages([
                    "data.consumableItems.{$key}.storage_location" => 'Sublokasi ini tidak memiliki stok baik. Pilih sublokasi yang tercantum pada petunjuk kolom.',
                ]);
            }

            $stockKey = "{$itemId}:{$warehouseId}:{$location}";
            $requested[$stockKey] = ($requested[$stockKey] ?? 0) + $quantity;

            if ($requested[$stockKey] > $stock->quantity) {
                throw ValidationException::withMessages([
                    "data.consumableItems.{$key}.qty_dispatched" => "Jumlah kirim melebihi stok sublokasi ini ({$stock->quantity}).",
                ]);
            }
        }
    }

    protected function afterCreate(): void
    {
        app(DispatchDeliveryOrderOutService::class)->handle($this->record);
    }
}
