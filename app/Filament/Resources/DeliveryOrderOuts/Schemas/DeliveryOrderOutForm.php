<?php

namespace App\Filament\Resources\DeliveryOrderOuts\Schemas;

use App\Models\ConsumableStock;
use App\Models\Item;
use App\Models\Project;
use App\Models\Warehouse;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;

class DeliveryOrderOutForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Informasi Surat Jalan')
                    ->description('Satu DO dapat mengambil barang dari beberapa gudang. Pilih barang terlebih dahulu; gudang yang memiliki stok baik akan ditampilkan pada setiap baris.')
                    ->columns(3)
                    ->columnSpanFull()
                    ->components([
                        TextInput::make('do_number')
                            ->label('Nomor DO Out')
                            ->default(fn () => 'DO-OUT-' . date('Ymd') . '-' . strtoupper(substr(uniqid(), -4)))
                            ->required()
                            ->unique(ignoreRecord: true)
                            ->maxLength(255),
                        Select::make('project_id')
                            ->label('Proyek Tujuan')
                            ->relationship('project', 'name')
                            ->searchable()
                            ->preload()
                            ->live()
                            ->afterStateUpdated(function ($state, Set $set): void {
                                $set('delivery_location', Project::query()->find($state)?->location ?? '');
                            })
                            ->disabled(fn ($record) => $record !== null)
                            ->required(),
                        TextInput::make('delivery_location')
                            ->label('Lokasi Pengiriman / Site')
                            ->helperText('Terisi dari lokasi proyek. Ubah jika titik bongkar/penerimaan berbeda.')
                            ->required()
                            ->maxLength(255)
                            ->disabled(fn ($record) => $record !== null),
                        DatePicker::make('do_date')
                            ->label('Tanggal Pengiriman')
                            ->default(now())
                            ->required(),
                        TextInput::make('recipient_name')
                            ->label('Nama Penerima di Lapangan')
                            ->placeholder('Nama PIC Site / Penerima')
                            ->required()
                            ->maxLength(255),
                        Select::make('dispatcher_user_id')
                            ->label('Petugas Pengirim')
                            ->relationship('dispatcher', 'name')
                            ->default(fn () => auth()->id())
                            ->required(),
                        Textarea::make('notes')
                            ->label('Catatan Pengiriman')
                            ->rows(2)
                            ->columnSpanFull(),
                    ]),

                Section::make('Daftar Barang yang Dikirim')
                    ->columnSpanFull()
                    ->description('Cari barang untuk melihat gudang yang memiliki stok baik. Jika barang tersedia di beberapa gudang, pilih gudang sumber untuk baris tersebut. Isi sublokasi bila stok disimpan di BOX/RAK tertentu.')
                    ->components([
                        Repeater::make('consumableItems')
                            ->relationship('consumableItems')
                            ->label('Barang')
                            ->addActionLabel('Tambah Barang')
                            ->itemLabel(function (array $state): ?string {
                                $item = Item::query()->find($state['item_id'] ?? null);
                                $warehouse = Warehouse::query()->find($state['warehouse_id'] ?? null);

                                return $item
                                    ? $item->item_code . ' — ' . $item->name . ($warehouse ? ' · ' . $warehouse->code : '') . ' · Qty ' . ($state['qty_dispatched'] ?? 1)
                                    : 'Barang baru';
                            })
                            ->collapsible()
                            ->columns(3)
                            // Keep this enabled while CreateRecord saves the new parent:
                            // at relationship-save time the parent record already exists.
                            ->disabled(fn (string $operation): bool => $operation === 'edit')
                            ->components([
                                Select::make('item_id')
                                    ->label('Barang (kode SP)')
                                    ->placeholder('Ketik kode SP atau nama barang...')
                                    ->options(fn (): array => self::availableItems())
                                    ->getSearchResultsUsing(fn (string $search): array => self::availableItems($search))
                                    ->getOptionLabelUsing(fn ($value): ?string => self::itemOptionLabel((int) $value))
                                    ->searchable()
                                    ->searchPrompt('Cari kode SP atau nama barang di semua gudang...')
                                    ->required()
                                    ->live()
                                    ->afterStateUpdated(function ($state, Get $get, Set $set): void {
                                        $set('warehouse_id', null);
                                        $set('storage_location', '');
                                        $set('qty_dispatched', 1);
                                        $warehouses = self::availableWarehouses((int) $state);
                                        if (count($warehouses) === 1) {
                                            $warehouseId = (int) array_key_first($warehouses);
                                            $set('warehouse_id', $warehouseId);
                                            $set('storage_location', self::singleStockLocation((int) $state, $warehouseId));
                                        }
                                    })
                                    ->columnSpanFull(),

                                Select::make('warehouse_id')
                                    ->label('Gudang Sumber')
                                    ->placeholder(fn (Get $get): string => $get('item_id') ? 'Pilih gudang yang stoknya tersedia...' : 'Pilih barang terlebih dahulu')
                                    ->options(fn (Get $get): array => self::availableWarehouses((int) $get('item_id')))
                                    ->searchable()
                                    ->required()
                                    ->disabled(fn (Get $get): bool => ! $get('item_id'))
                                    ->live()
                                    ->afterStateUpdated(function ($state, Get $get, Set $set): void {
                                        $set('storage_location', self::singleStockLocation((int) $get('item_id'), (int) $state));
                                        $set('qty_dispatched', 1);
                                    }),

                                TextInput::make('storage_location')
                                    ->label('Sublokasi Asal')
                                    ->placeholder('Umum, BOX 1, RAK 3...')
                                    ->dehydrateStateUsing(fn ($state) => mb_strtoupper(trim((string) $state)))
                                    ->helperText(function (Get $get): string {
                                        $locations = self::stockLocations((int) $get('item_id'), (int) $get('warehouse_id'));
                                        if ($locations === []) {
                                            return 'Pilih barang dan gudang sumber terlebih dahulu.';
                                        }
                                        return 'Sublokasi tersedia: ' . implode(', ', array_map(
                                            fn (array $location): string => ($location['location'] === '' ? 'Umum' : $location['location']) . ' (' . $location['quantity'] . ')',
                                            $locations,
                                        )) . '. Kosongkan hanya untuk lokasi umum.';
                                    })
                                    ->maxLength(255),

                                TextInput::make('qty_dispatched')
                                    ->label('Qty Kirim')
                                    ->numeric()
                                    ->integer()
                                    ->default(1)
                                    ->minValue(1)
                                    ->maxValue(fn (Get $get): ?int => self::stockAtLocation(
                                        (int) $get('item_id'),
                                        (int) $get('warehouse_id'),
                                        trim((string) $get('storage_location')),
                                    ))
                                    ->helperText(function (Get $get): ?string {
                                        $maximum = self::stockAtLocation(
                                            (int) $get('item_id'),
                                            (int) $get('warehouse_id'),
                                            trim((string) $get('storage_location')),
                                        );

                                        return $maximum === null ? null : "Maksimum di gudang/sublokasi ini: {$maximum}";
                                    })
                                    ->required(),
                            ])
                            ->defaultItems(0),
                    ]),
            ]);
    }

    /** @return array<int, string> */
    private static function availableItems(?string $search = null): array
    {
        $query = ConsumableStock::query()
            ->join('items', 'items.id', '=', 'consumable_stocks.item_id')
            ->where('consumable_stocks.quantity', '>', 0)
            ->where('consumable_stocks.condition', 'good')
            ->select('items.id', 'items.item_code', 'items.name', 'items.unit')
            ->selectRaw('SUM(consumable_stocks.quantity) as total_quantity')
            ->groupBy('items.id', 'items.item_code', 'items.name', 'items.unit')
            ->orderBy('items.item_code');

        if (filled($search)) {
            $term = '%' . mb_strtolower(trim($search)) . '%';
            $query->where(fn ($itemQuery) => $itemQuery
                ->whereRaw('LOWER(items.item_code) LIKE ?', [$term])
                ->orWhereRaw('LOWER(items.name) LIKE ?', [$term]));
        }

        $items = $query->limit(50)->get();
        $itemIds = $items->pluck('id')->all();
        $warehouseLabels = self::warehouseLabelsByItem($itemIds);

        return $items->mapWithKeys(fn ($item): array => [
            $item->id => self::formatItemLabel(
                $item->item_code,
                $item->name,
                $item->unit,
                (int) $item->total_quantity,
                $warehouseLabels[$item->id] ?? [],
            ),
        ])->all();
    }

    private static function itemOptionLabel(int $itemId): ?string
    {
        return self::rememberForRequest("item-label:{$itemId}", function () use ($itemId): ?string {
            $item = Item::query()->find($itemId);
            if (! $item) {
                return null;
            }

            $quantity = (int) ConsumableStock::query()
                ->where('item_id', $itemId)
                ->where('condition', 'good')
                ->where('quantity', '>', 0)
                ->sum('quantity');

            return self::formatItemLabel($item->item_code, $item->name, $item->unit, $quantity, self::warehouseLabelsByItem([$itemId])[$itemId] ?? []);
        });
    }

    /** @param array<int, string> $warehouses */
    private static function formatItemLabel(string $code, string $name, string $unit, int $quantity, array $warehouses): string
    {
        $breakdown = implode(', ', $warehouses);

        return "{$code} — {$name} (Total {$quantity} {$unit}" . ($breakdown !== '' ? "; {$breakdown}" : '') . ')';
    }

    /** @return array<int, string> */
    private static function availableWarehouses(int $itemId): array
    {
        if ($itemId < 1) {
            return [];
        }

        return self::warehouseLabelsByItem([$itemId])[$itemId] ?? [];
    }

    /** @param array<int, int> $itemIds
     *  @return array<int, array<int, string>>
     */
    private static function warehouseLabelsByItem(array $itemIds): array
    {
        if ($itemIds === []) {
            return [];
        }

        return self::rememberForRequest('warehouse-labels:' . implode(',', $itemIds), fn (): array => ConsumableStock::query()
            ->join('warehouses', 'warehouses.id', '=', 'consumable_stocks.warehouse_id')
            ->whereIn('consumable_stocks.item_id', $itemIds)
            ->where('consumable_stocks.condition', 'good')
            ->where('consumable_stocks.quantity', '>', 0)
            ->select('consumable_stocks.item_id', 'warehouses.id', 'warehouses.code', 'warehouses.name')
            ->selectRaw('SUM(consumable_stocks.quantity) as total_quantity')
            ->groupBy('consumable_stocks.item_id', 'warehouses.id', 'warehouses.code', 'warehouses.name')
            ->orderBy('consumable_stocks.item_id')
            ->orderBy('warehouses.code')
            ->get()
            ->groupBy('item_id')
            ->map(fn ($rows): array => $rows->mapWithKeys(fn ($warehouse): array => [
                $warehouse->id => "{$warehouse->code} ({$warehouse->total_quantity})",
            ])->all())
            ->all());
    }

    private static function stockAtLocation(int $itemId, int $warehouseId, string $location): ?int
    {
        if ($itemId < 1 || $warehouseId < 1) {
            return null;
        }

        $key = 'stock-at:' . serialize([$itemId, $warehouseId, $location]);

        return self::rememberForRequest($key, fn (): ?int => ConsumableStock::query()
            ->where('warehouse_id', $warehouseId)
            ->where('item_id', $itemId)
            ->where('storage_location', $location)
            ->where('condition', 'good')
            ->value('quantity'));
    }

    /** @return array<int, array{location: string, quantity: int}> */
    private static function stockLocations(int $itemId, int $warehouseId): array
    {
        if ($itemId < 1 || $warehouseId < 1) {
            return [];
        }

        return self::rememberForRequest("stock-locations:{$itemId}:{$warehouseId}", fn (): array => ConsumableStock::query()
            ->where('item_id', $itemId)
            ->where('warehouse_id', $warehouseId)
            ->where('condition', 'good')
            ->where('quantity', '>', 0)
            ->orderBy('storage_location')
            ->get(['storage_location', 'quantity'])
            ->map(fn (ConsumableStock $stock): array => [
                'location' => (string) $stock->storage_location,
                'quantity' => (int) $stock->quantity,
            ])->all());
    }

    private static function singleStockLocation(int $itemId, int $warehouseId): string
    {
        $locations = self::stockLocations($itemId, $warehouseId);

        return count($locations) === 1 ? $locations[0]['location'] : '';
    }

    private static function rememberForRequest(string $key, \Closure $lookup): mixed
    {
        $attributes = request()->attributes;
        $key = self::class . ':' . $key;

        if (! $attributes->has($key)) {
            $attributes->set($key, $lookup());
        }

        return $attributes->get($key);
    }
}
