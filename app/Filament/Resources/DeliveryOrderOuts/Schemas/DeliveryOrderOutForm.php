<?php

namespace App\Filament\Resources\DeliveryOrderOuts\Schemas;

use App\Models\ConsumableStock;
use App\Models\Project;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;

class DeliveryOrderOutForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Informasi Surat Jalan')
                    ->columns(3)
                    ->columnSpanFull()
                    ->components([
                        TextInput::make('do_number')
                            ->label('Nomor DO Out')
                            ->default(fn () => 'DO-OUT-' . date('Ymd') . '-' . strtoupper(substr(uniqid(), -4)))
                            ->required()
                            ->unique(ignoreRecord: true)
                            ->maxLength(255),
                        Select::make('source_warehouse_id')
                            ->label('Gudang Asal (Pengirim)')
                            ->relationship('sourceWarehouse', 'name')
                            ->searchable()
                            ->preload()
                            ->required()
                            ->live()
                            ->disabled(fn ($record) => $record !== null),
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
                            ->description('Semua kategori memakai kuantitas stok. Isi sublokasi asal jika barang berada di BOX/RAK tertentu.')
                            ->components([
                                Repeater::make('consumableItems')
                                    ->relationship('consumableItems')
                                    ->label('Barang')
                                    ->addActionLabel('Tambah Barang')
                                    ->columns(3)
                                    ->components([
                                        Select::make('item_id')
                                            ->label('Barang (kode SP)')
                                            ->placeholder(fn ($get) => ($get('source_warehouse_id', true) ?? $get('../../source_warehouse_id'))
                                                ? 'Ketik kode SP atau nama barang...'
                                                : 'Pilih Gudang Asal Terlebih Dahulu')
                                            ->disabled(fn ($get) => ! ($get('source_warehouse_id', true) ?? $get('../../source_warehouse_id')))
                                            ->getSearchResultsUsing(function (string $search, $get): array {
                                                $warehouseId = $get('source_warehouse_id', true) ?? $get('../../source_warehouse_id');
                                                if (! $warehouseId) {
                                                    return [];
                                                }

                                                $term = '%' . mb_strtolower(trim($search)) . '%';

                                                return ConsumableStock::query()
                                                    ->join('items', 'items.id', '=', 'consumable_stocks.item_id')
                                                    ->select('consumable_stocks.item_id')
                                                    ->selectRaw('SUM(consumable_stocks.quantity) as total_quantity')
                                                    ->where('consumable_stocks.warehouse_id', $warehouseId)
                                                    ->where(function ($query) use ($term): void {
                                                        $query->whereRaw('LOWER(items.item_code) LIKE ?', [$term])
                                                            ->orWhereRaw('LOWER(items.name) LIKE ?', [$term]);
                                                    })
                                                    ->where('consumable_stocks.quantity', '>', 0)
                                                    ->where('consumable_stocks.condition', 'good')
                                                    ->groupBy('consumable_stocks.item_id', 'items.item_code', 'items.name', 'items.unit')
                                                    ->orderBy('items.item_code')
                                                    ->limit(50)
                                                    ->with('item')
                                                    ->get()
                                                    ->mapWithKeys(fn ($stock): array => [$stock->item_id => "{$stock->item?->item_code} — {$stock->item?->name} (Stok baik: {$stock->total_quantity} {$stock->item?->unit})"])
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

                                        TextInput::make('storage_location')
                                            ->label('Sublokasi Asal')
                                            ->placeholder('Contoh: BOX 1 atau RAK 3')
                                            ->dehydrateStateUsing(fn ($state) => mb_strtoupper(trim((string) $state)))
                                            ->helperText('Isi persis sesuai sublokasi stok; kosongkan untuk lokasi umum.')
                                            ->maxLength(255)
                                            ->columnSpan(1),

                                        TextInput::make('qty_dispatched')
                                            ->label('Qty Kirim')
                                            ->numeric()
                                            ->default(1)
                                            ->minValue(1)
                                            ->maxValue(function ($get) {
                                                $warehouseId = $get('source_warehouse_id', true) ?? $get('../../source_warehouse_id');
                                                $itemId = $get('item_id');
                                                if (! $warehouseId || ! $itemId) {
                                                    return null;
                                                }
                                                $location = trim((string) $get('storage_location'));
                                                $stock = ConsumableStock::where('warehouse_id', $warehouseId)->where('item_id', $itemId)->where('storage_location', $location)->where('condition', 'good')->first();

                                                return $stock?->quantity ?? 1;
                                            })
                                            ->helperText(function ($get) {
                                                $warehouseId = $get('source_warehouse_id', true) ?? $get('../../source_warehouse_id');
                                                $itemId = $get('item_id');
                                                if (! $warehouseId || ! $itemId) {
                                                    return null;
                                                }
                                                $location = trim((string) $get('storage_location'));
                                                $stock = ConsumableStock::where('warehouse_id', $warehouseId)->where('item_id', $itemId)->where('storage_location', $location)->where('condition', 'good')->first();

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
