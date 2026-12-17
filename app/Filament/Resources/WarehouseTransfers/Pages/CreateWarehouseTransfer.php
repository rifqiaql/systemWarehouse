<?php

namespace App\Filament\Resources\WarehouseTransfers\Pages;

use App\Filament\Resources\WarehouseTransfers\WarehouseTransferResource;
use App\Models\ConsumableStock;
use App\Models\Item;
use App\Models\WarehouseTransfer;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Support\Facades\Gate;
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

        Gate::authorize('create', WarehouseTransfer::class);
        Gate::authorize('view', $record->sourceWarehouse);
        Gate::authorize('view', $record->destinationWarehouse);

        // Filament's create transaction includes the record and its relationship rows.
        // Throwing here rolls all of them back together with the stock updates.
        $lines = $record->consumableItems()->orderBy('item_id')->orderBy('source_location')->get();
        if ($lines->isEmpty()) {
            throw ValidationException::withMessages([
                'consumableItems' => 'Mutasi harus memiliki setidaknya satu baris barang.',
            ]);
        }

        $quantities = $lines->groupBy(fn ($line) => $line->item_id . '|' . mb_strtoupper(trim((string) $line->source_location)) . '|' . mb_strtoupper(trim((string) $line->destination_location)))
            ->map(fn ($items) => $items->sum('quantity'))
            ->sortKeys();
        if ($quantities->contains(fn ($quantity) => (int) $quantity < 1)) {
            throw ValidationException::withMessages([
                'consumableItems' => 'Jumlah barang yang dimutasi harus lebih besar dari nol.',
            ]);
        }

        $sourceStocks = collect();
        foreach ($quantities as $key => $quantity) {
            [$itemId, $sourceLocation] = explode('|', $key, 3);
            $item = Item::query()->lockForUpdate()->find($itemId);
            if (! $item) {
                throw ValidationException::withMessages([
                    'consumableItems' => 'Mutasi hanya menerima Master Item yang valid.',
                ]);
            }

            $stock = ConsumableStock::query()
                ->where('warehouse_id', $record->source_warehouse_id)
                ->where('item_id', $itemId)
                ->where('storage_location', $sourceLocation)
                ->where('condition', 'good')
                ->lockForUpdate()
                ->first();

            if (! $stock || $stock->quantity < $quantity) {
                throw ValidationException::withMessages([
                    'consumableItems' => 'Stok gudang asal tidak mencukupi untuk salah satu material.',
                ]);
            }

            $sourceStocks->put($key, $stock);
        }

        foreach ($quantities as $key => $quantity) {
            [$itemId, $sourceLocation, $destinationLocation] = explode('|', $key, 3);
            app(\App\Services\ChangeInventoryStock::class)->change((int) $itemId, (int) $record->source_warehouse_id, -((int) $quantity), 'warehouse_transfer_out', $sourceLocation, 'good', $record, auth()->id(), "Mutasi {$record->transfer_number}");
            app(\App\Services\ChangeInventoryStock::class)->change((int) $itemId, (int) $record->destination_warehouse_id, (int) $quantity, 'warehouse_transfer_in', $destinationLocation, 'good', $record, auth()->id(), "Mutasi {$record->transfer_number}");
        }
    }
}
