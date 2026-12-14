<?php

namespace App\Filament\Resources\WarehouseTransfers\Pages;

use App\Filament\Resources\WarehouseTransfers\WarehouseTransferResource;
use App\Models\ConsumableStock;
use App\Models\Item;
use App\Models\ToolAsset;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Validation\ValidationException;

class CreateWarehouseTransfer extends CreateRecord
{
    protected static string $resource = WarehouseTransferResource::class;

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }

    protected function afterCreate(): void
    {
        $record = $this->record;

        // Filament's create transaction includes the record and its relationship rows.
        // Throwing here rolls all of them back together with the stock updates.
        $assetIds = $record->toolItems()->orderBy('tool_asset_id')->pluck('tool_asset_id');
        if ($assetIds->count() !== $assetIds->unique()->count()) {
            throw ValidationException::withMessages([
                'toolItems' => 'Unit alat yang sama hanya boleh dicantumkan satu kali dalam mutasi.',
            ]);
        }

        $lines = $record->consumableItems()->orderBy('item_id')->get();
        if ($assetIds->isEmpty() && $lines->isEmpty()) {
            throw ValidationException::withMessages([
                'toolItems' => 'Mutasi harus memiliki setidaknya satu alat atau material.',
            ]);
        }

        $quantities = $lines->groupBy('item_id')->map(fn ($items) => $items->sum('quantity'))->sortKeys();
        if ($quantities->contains(fn ($quantity) => (int) $quantity < 1)) {
            throw ValidationException::withMessages([
                'consumableItems' => 'Jumlah material yang dimutasi harus lebih besar dari nol.',
            ]);
        }

        foreach ($assetIds as $assetId) {
            $asset = ToolAsset::query()->lockForUpdate()->find($assetId);
            if (! $asset || $asset->ownership_type !== 'owned'
                || $asset->current_status !== 'available'
                || (int) $asset->current_warehouse_id !== (int) $record->source_warehouse_id) {
                throw ValidationException::withMessages([
                    'toolItems' => 'Mutasi hanya dapat memakai unit milik perusahaan yang tersedia di gudang asal.',
                ]);
            }
        }

        $sourceStocks = collect();
        foreach ($quantities as $itemId => $quantity) {
            $item = Item::query()->lockForUpdate()->find($itemId);
            if (! $item || $item->type !== 'consumable') {
                throw ValidationException::withMessages([
                    'consumableItems' => 'Mutasi material hanya menerima item bertipe consumable.',
                ]);
            }

            $stock = ConsumableStock::query()
                ->where('warehouse_id', $record->source_warehouse_id)
                ->where('item_id', $itemId)
                ->lockForUpdate()
                ->first();

            if (! $stock || $stock->quantity < $quantity) {
                throw ValidationException::withMessages([
                    'consumableItems' => 'Stok gudang asal tidak mencukupi untuk salah satu material.',
                ]);
            }

            $sourceStocks->put($itemId, $stock);
        }

        foreach ($assetIds as $assetId) {
            ToolAsset::query()->whereKey($assetId)->update([
                'current_warehouse_id' => $record->destination_warehouse_id,
                'current_project_id' => null,
            ]);
        }

        foreach ($quantities as $itemId => $quantity) {
            $sourceStocks->get($itemId)->decrement('quantity', $quantity);

            ConsumableStock::query()->insertOrIgnore([
                'item_id' => $itemId,
                'warehouse_id' => $record->destination_warehouse_id,
                'quantity' => 0,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            ConsumableStock::query()
                ->where('warehouse_id', $record->destination_warehouse_id)
                ->where('item_id', $itemId)
                ->lockForUpdate()
                ->firstOrFail()
                ->increment('quantity', $quantity);
        }
    }
}
