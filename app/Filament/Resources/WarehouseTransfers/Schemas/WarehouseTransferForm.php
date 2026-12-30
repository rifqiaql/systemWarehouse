<?php

namespace App\Filament\Resources\WarehouseTransfers\Schemas;

use App\Models\ConsumableStock;
use App\Models\Warehouse;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;

class WarehouseTransferForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Informasi Mutasi / Pemindahan Gudang')
                    ->columns(3)
                    ->columnSpanFull()
                    ->components([
                        TextInput::make('transfer_number')
                            ->label('Nomor Mutasi (Transfer)')
                            ->default(fn () => 'TRF-' . date('Ymd') . '-' . strtoupper(substr(uniqid(), -4)))
                            ->required()
                            ->unique(ignoreRecord: true)
                            ->maxLength(255),
                        Select::make('source_warehouse_id')
                            ->label('Gudang Asal')
                            ->relationship('sourceWarehouse', 'name')
                            ->searchable()
                            ->preload()
                            ->required()
                            ->live()
                            ->afterStateUpdated(fn (Set $set) => $set('consumableItems', []))
                            ->disabled(fn ($record) => $record !== null),
                        Select::make('destination_warehouse_id')
                            ->label('Gudang Tujuan')
                            ->relationship('destinationWarehouse', 'name', function ($query, $get) {
                                $sourceId = $get('source_warehouse_id');
                                if ($sourceId) {
                                    $query->where('id', '!=', $sourceId);
                                }
                            })
                            ->searchable()
                            ->preload()
                            ->required()
                            ->different('source_warehouse_id')
                            ->disabled(fn ($record) => $record !== null),
                        DatePicker::make('transfer_date')
                            ->label('Tanggal Pemindahan')
                            ->default(now())
                            ->required(),
                        Select::make('user_id')
                            ->label('Petugas Mutasi')
                            ->relationship('user', 'name')
                            ->default(fn () => auth()->id())
                            ->required(),
                        Textarea::make('notes')
                            ->label('Catatan Mutasi')
                            ->placeholder('Misal: Relokasi stok dari Gudang GD 2 ke Gudang GD 1')
                            ->rows(2)
                            ->columnSpanFull(),
                    ]),

                Section::make('Daftar Barang yang Dimutasi')
                            ->columnSpanFull()
                            ->description('Semua kategori dihitung per kuantitas. Sublokasi tujuan dapat diisi untuk lokasi rak/box.')
                            ->components([
                                Repeater::make('consumableItems')
                                    ->relationship('consumableItems')
                                    ->label('Barang')
                                    ->addActionLabel('Tambah Barang Mutasi')
                                    ->itemLabel(fn (array $state): ?string => filled($state['item_id'] ?? null)
                                        ? (\App\Models\Item::find($state['item_id'])?->name ?? 'Barang terpilih') . ' — Qty ' . ($state['quantity'] ?? 1)
                                        : 'Barang mutasi baru')
                                    ->collapsible()
                                    ->columns(4)
                                    ->components([
                                        Select::make('item_id')
                                            ->label('Barang (kode SP)')
                                            ->placeholder(fn (Get $get) => ($get('source_warehouse_id', true) ?? $get('../../source_warehouse_id'))
                                                ? 'Pilih barang atau cari kode SP/nama...'
                                                : 'Pilih Gudang Asal Terlebih Dahulu')
                                            ->disabled(fn ($get) => ! ($get('source_warehouse_id', true) ?? $get('../../source_warehouse_id')))
                                            ->options(fn (Get $get): array => self::availableItems(
                                                (int) ($get('source_warehouse_id', true) ?? $get('../../source_warehouse_id') ?? 0),
                                            ))
                                            ->getSearchResultsUsing(fn (string $search, Get $get): array => self::availableItems(
                                                (int) ($get('source_warehouse_id', true) ?? $get('../../source_warehouse_id') ?? 0),
                                                $search,
                                            ))
                                            ->getOptionLabelUsing(function ($value) {
                                                $item = \App\Models\Item::find($value);
                                                return $item ? "{$item->item_code} - {$item->name} ({$item->unit})" : (string) $value;
                                            })
                                            ->searchable()
                                            ->searchPrompt('Cari kode SP atau nama barang di gudang asal...')
                                            ->required()
                                            ->live()
                                            ->afterStateUpdated(function ($state, Get $get, Set $set): void {
                                                $sourceId = (int) ($get('source_warehouse_id', true) ?? $get('../../source_warehouse_id') ?? 0);
                                                $locations = self::stockLocations($sourceId, (int) $state);
                                                if (count($locations) === 1) {
                                                    $set('source_location', $locations[0]['location']);
                                                } else {
                                                    $set('source_location', '');
                                                }
                                                $set('quantity', 1);
                                            })
                                            ->columnSpanFull(),

                                        TextInput::make('source_location')
                                            ->label('Sublokasi Asal')
                                            ->placeholder('Contoh: BOX 1 / RAK 3')
                                            ->dehydrateStateUsing(fn ($state) => mb_strtoupper(trim((string) $state)))
                                            ->live(onBlur: true)
                                            ->helperText(function (Get $get): ?string {
                                                $sourceId = (int) ($get('source_warehouse_id', true) ?? $get('../../source_warehouse_id') ?? 0);
                                                $locations = self::stockLocations($sourceId, (int) $get('item_id'));
                                                if ($locations === []) {
                                                    return null;
                                                }

                                                return 'Sublokasi tersedia: ' . implode(', ', array_map(
                                                    fn (array $stock): string => ($stock['location'] === '' ? 'Umum' : $stock['location']) . ' (' . $stock['quantity'] . ')',
                                                    $locations,
                                                ));
                                            })
                                            ->maxLength(255),
                                        TextInput::make('destination_location')
                                            ->label('Sublokasi Tujuan')
                                            ->placeholder('Contoh: RAK 2')
                                            ->dehydrateStateUsing(fn ($state) => mb_strtoupper(trim((string) $state)))
                                            ->maxLength(255),

                                        TextInput::make('quantity')
                                            ->label('Jumlah Mutasi')
                                            ->numeric()
                                            ->default(1)
                                            ->minValue(1)
                                            ->maxValue(function ($get) {
                                                $sourceId = $get('source_warehouse_id', true) ?? $get('../../source_warehouse_id');
                                                $itemId = $get('item_id');
                                                if (! $sourceId || ! $itemId) {
                                                    return null;
                                                }
                                                $location = mb_strtoupper(trim((string) $get('source_location')));
                                                $stock = ConsumableStock::where('warehouse_id', $sourceId)->where('item_id', $itemId)->where('storage_location', $location)->where('condition', 'good')->first();

                                                return $stock?->quantity ?? 1;
                                            })
                                            ->helperText(function ($get) {
                                                $sourceId = $get('source_warehouse_id', true) ?? $get('../../source_warehouse_id');
                                                $itemId = $get('item_id');
                                                if (! $sourceId || ! $itemId) {
                                                    return null;
                                                }
                                                $location = mb_strtoupper(trim((string) $get('source_location')));
                                                $stock = ConsumableStock::where('warehouse_id', $sourceId)->where('item_id', $itemId)->where('storage_location', $location)->where('condition', 'good')->first();

                                                return $stock ? "Maksimum: {$stock->quantity}" : null;
                                            })
                                            ->required()
                                            ->columnSpan(1),
                                    ])
                                    ->defaultItems(0),
                            ]),
            ]);
    }

    /** @return array<int, string> */
    private static function availableItems(int $warehouseId, ?string $search = null): array
    {
        if ($warehouseId < 1) {
            return [];
        }

        $query = ConsumableStock::query()
            ->join('items', 'items.id', '=', 'consumable_stocks.item_id')
            ->select('consumable_stocks.item_id')
            ->selectRaw('SUM(consumable_stocks.quantity) as total_quantity')
            ->where('consumable_stocks.warehouse_id', $warehouseId)
            ->where('consumable_stocks.quantity', '>', 0)
            ->where('consumable_stocks.condition', 'good')
            ->groupBy('consumable_stocks.item_id', 'items.item_code', 'items.name', 'items.unit')
            ->orderBy('items.item_code');

        if (filled($search)) {
            $term = '%' . mb_strtolower(trim($search)) . '%';
            $query->where(fn ($itemQuery) => $itemQuery
                ->whereRaw('LOWER(items.item_code) LIKE ?', [$term])
                ->orWhereRaw('LOWER(items.name) LIKE ?', [$term]));
        }

        return $query
            ->limit(50)
            ->with('item')
            ->get()
            ->mapWithKeys(fn ($stock): array => [$stock->item_id => "{$stock->item?->item_code} — {$stock->item?->name} (Stok asal: {$stock->total_quantity} {$stock->item?->unit})"])
            ->all();
    }

    /** @return array<int, array{location: string, quantity: int}> */
    private static function stockLocations(int $warehouseId, int $itemId): array
    {
        if ($warehouseId < 1 || $itemId < 1) {
            return [];
        }

        return ConsumableStock::query()
            ->where('warehouse_id', $warehouseId)
            ->where('item_id', $itemId)
            ->where('condition', 'good')
            ->where('quantity', '>', 0)
            ->orderBy('storage_location')
            ->get(['storage_location', 'quantity'])
            ->map(fn (ConsumableStock $stock): array => [
                'location' => (string) $stock->storage_location,
                'quantity' => (int) $stock->quantity,
            ])
            ->all();
    }
}
