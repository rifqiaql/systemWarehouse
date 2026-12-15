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
                            ->placeholder('Misal: Relokasi stok baru dibeli dari Temporary Warehouse ke Gudang Utama')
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
                                    ->columns(4)
                                    ->components([
                                        Select::make('item_id')
                                            ->label('Barang (kode SP)')
                                            ->placeholder(fn ($get) => ($get('source_warehouse_id', true) ?? $get('../../source_warehouse_id'))
                                                ? 'Ketik kode SP atau nama barang...'
                                                : 'Pilih Gudang Asal Terlebih Dahulu')
                                            ->disabled(fn ($get) => ! ($get('source_warehouse_id', true) ?? $get('../../source_warehouse_id')))
                                            ->getSearchResultsUsing(function (string $search, $get): array {
                                                $sourceId = $get('source_warehouse_id', true) ?? $get('../../source_warehouse_id');
                                                if (! $sourceId) {
                                                    return [];
                                                }

                                                $term = '%' . mb_strtolower(trim($search)) . '%';

                                                return ConsumableStock::query()
                                                    ->join('items', 'items.id', '=', 'consumable_stocks.item_id')
                                                    ->select('consumable_stocks.item_id')
                                                    ->selectRaw('SUM(consumable_stocks.quantity) as total_quantity')
                                                    ->where('consumable_stocks.warehouse_id', $sourceId)
                                                    ->where('consumable_stocks.quantity', '>', 0)
                                                    ->where('consumable_stocks.condition', 'good')
                                                    ->where(function ($query) use ($term): void {
                                                        $query->whereRaw('LOWER(items.item_code) LIKE ?', [$term])
                                                            ->orWhereRaw('LOWER(items.name) LIKE ?', [$term]);
                                                    })
                                                    ->groupBy('consumable_stocks.item_id', 'items.item_code', 'items.name', 'items.unit')
                                                    ->orderBy('items.item_code')
                                                    ->limit(50)
                                                    ->with('item')
                                                    ->get()
                                                    ->mapWithKeys(fn ($stock): array => [$stock->item_id => "{$stock->item?->item_code} — {$stock->item?->name} (Stok asal: {$stock->total_quantity} {$stock->item?->unit})"])
                                                    ->all();
                                            })
                                            ->getOptionLabelUsing(function ($value) {
                                                $item = \App\Models\Item::find($value);
                                                return $item ? "{$item->item_code} - {$item->name} ({$item->unit})" : (string) $value;
                                            })
                                            ->searchable()
                                            ->required()
                                            ->live()
                                            ->columnSpanFull(),

                                        TextInput::make('source_location')
                                            ->label('Sublokasi Asal')
                                            ->placeholder('Contoh: BOX 1 / RAK 3')
                                            ->dehydrateStateUsing(fn ($state) => mb_strtoupper(trim((string) $state)))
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
                                                $location = trim((string) $get('source_location'));
                                                $stock = ConsumableStock::where('warehouse_id', $sourceId)->where('item_id', $itemId)->where('storage_location', $location)->where('condition', 'good')->first();

                                                return $stock?->quantity ?? 1;
                                            })
                                            ->helperText(function ($get) {
                                                $sourceId = $get('source_warehouse_id', true) ?? $get('../../source_warehouse_id');
                                                $itemId = $get('item_id');
                                                if (! $sourceId || ! $itemId) {
                                                    return null;
                                                }
                                                $location = trim((string) $get('source_location'));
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
}
