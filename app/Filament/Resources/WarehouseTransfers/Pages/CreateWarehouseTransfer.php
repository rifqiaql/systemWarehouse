<?php

namespace App\Filament\Resources\WarehouseTransfers\Pages;

use App\Filament\Resources\WarehouseTransfers\WarehouseTransferResource;
use App\Models\ConsumableStock;
use App\Models\ToolAsset;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CreateWarehouseTransfer extends CreateRecord
{
    protected static string $resource = WarehouseTransferResource::class;

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }

    protected function beforeCreate(): void
    {
        $sourceWarehouseId = $this->data['source_warehouse_id'] ?? null;

        foreach ($this->data['toolItems'] ?? [] as $toolItem) {
            $asset = ToolAsset::query()->find($toolItem['tool_asset_id'] ?? null);

            if (! $asset || $asset->ownership_type !== 'owned'
                || $asset->current_status !== 'available'
                || (int) $asset->current_warehouse_id !== (int) $sourceWarehouseId) {
                throw ValidationException::withMessages([
                    'toolItems' => 'Mutasi hanya dapat menggunakan unit milik perusahaan yang tersedia di gudang asal.',
                ]);
            }
        }
    }

    protected function afterCreate(): void
    {
        DB::transaction(function () {
            $record = $this->record;

            // 1. Mutasi Lokasi Alat & Mesin
            foreach ($record->toolItems as $toolItem) {
                $toolAsset = ToolAsset::query()
                    ->where('ownership_type', 'owned')
                    ->find($toolItem->tool_asset_id);
                if ($toolAsset) {
                    $toolAsset->update([
                        'current_warehouse_id' => $record->destination_warehouse_id,
                    ]);
                }
            }

            // 2. Mutasi Stok Consumable
            foreach ($record->consumableItems as $consumableItem) {
                // Kurangi dari gudang asal
                $sourceStock = ConsumableStock::where('warehouse_id', $record->source_warehouse_id)
                    ->where('item_id', $consumableItem->item_id)
                    ->first();

                if ($sourceStock) {
                    $sourceStock->decrement('quantity', $consumableItem->quantity);
                }

                // Tambahkan ke gudang tujuan
                $destStock = ConsumableStock::firstOrCreate(
                    [
                        'warehouse_id' => $record->destination_warehouse_id,
                        'item_id' => $consumableItem->item_id,
                    ],
                    [
                        'quantity' => 0,
                    ]
                );
                $destStock->increment('quantity', $consumableItem->quantity);
            }
        });
    }
}
