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

    protected function beforeCreate(): void
    {
        $sourceWarehouseId = (int) ($this->data['source_warehouse_id'] ?? 0);
        $destinationWarehouseId = (int) ($this->data['destination_warehouse_id'] ?? 0);
        $lines = $this->data['consumableItems'] ?? [];

        if ($sourceWarehouseId < 1 || $destinationWarehouseId < 1 || $sourceWarehouseId === $destinationWarehouseId) {
            throw ValidationException::withMessages([
                'data.destination_warehouse_id' => 'Pilih gudang tujuan yang berbeda dari gudang asal.',
            ]);
        }

        if ($lines === []) {
            throw ValidationException::withMessages([
                'data.consumableItems' => 'Mutasi harus memiliki setidaknya satu baris barang.',
            ]);
        }

        $requested = [];

        foreach ($lines as $key => $line) {
            $itemId = (int) ($line['item_id'] ?? 0);
            $location = mb_strtoupper(trim((string) ($line['source_location'] ?? '')));
            $quantity = (int) ($line['quantity'] ?? 0);

            if ($itemId < 1 || $quantity < 1) {
                continue;
            }

            $stock = ConsumableStock::query()
                ->where('warehouse_id', $sourceWarehouseId)
                ->where('item_id', $itemId)
                ->where('storage_location', $location)
                ->where('condition', 'good')
                ->first();

            if (! $stock || $stock->quantity < 1) {
                $locations = ConsumableStock::query()
                    ->where('warehouse_id', $sourceWarehouseId)
                    ->where('item_id', $itemId)
                    ->where('condition', 'good')
                    ->where('quantity', '>', 0)
                    ->orderBy('storage_location')
                    ->pluck('storage_location')
                    ->map(fn (string $value): string => $value === '' ? 'Umum' : $value)
                    ->implode(', ');

                throw ValidationException::withMessages([
                    "data.consumableItems.{$key}.source_location" => $locations !== ''
                        ? "Stok tersedia di: {$locations}."
                        : 'Tidak ada stok baik untuk barang ini di gudang asal.',
                ]);
            }

            $stockKey = "{$itemId}:{$location}";
            $requested[$stockKey] = ($requested[$stockKey] ?? 0) + $quantity;

            if ($requested[$stockKey] > $stock->quantity) {
                throw ValidationException::withMessages([
                    "data.consumableItems.{$key}.quantity" => "Jumlah mutasi melebihi saldo sublokasi ini ({$stock->quantity}).",
                ]);
            }
        }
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
