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
                            ->description('Semua kategori memakai kuantitas stok. Isi sublokasi asal jika barang berada di BOX/RAK tertentu.')
                            ->components([
                                Repeater::make('consumableItems')
                                    ->relationship('consumableItems')
                                    ->label('Barang')
                                    ->addActionLabel('Tambah Barang')
                                    ->columns(3)
                                    ->components([
                                        Select::make('item_id')
                                            ->label('Pilih Master Item')
                                            ->placeholder(fn ($get) => ($get('source_warehouse_id', true) ?? $get('../../source_warehouse_id'))
                                                ? 'Pilih material...'
                                                : 'Pilih Gudang Asal Terlebih Dahulu')
                                            ->disabled(fn ($get) => ! ($get('source_warehouse_id', true) ?? $get('../../source_warehouse_id')))
                                            ->options(function ($get, $state) {
                                                $warehouseId = $get('source_warehouse_id', true) ?? $get('../../source_warehouse_id');
                                                if (! $warehouseId && ! $state) {
                                                    return [];
                                                }

                                                $stocks = ConsumableStock::with('item')
                                                    ->where('warehouse_id', $warehouseId)
                                                    ->where('quantity', '>', 0)
                                                    ->where('condition', 'good')
                                                    ->get();

                                                $options = $stocks->groupBy('item_id')->mapWithKeys(function ($itemStocks) {
                                                    $stock = $itemStocks->first();
                                                    $name = $stock->item?->name ?? 'Item';
                                                    $unit = $stock->item?->unit ?? 'Unit';

                                                    return [$stock->item_id => "{$stock->item?->item_code} — {$name} (Sisa: {$itemStocks->sum('quantity')} {$unit})"];
                                                })->toArray();

                                                if ($state && ! isset($options[$state])) {
                                                    $item = \App\Models\Item::find($state);
                                                    if ($item) {
                                                        $options[$state] = "{$item->name} ({$item->unit})";
                                                    }
                                                }

                                                return $options;
                                            })
                                            ->getOptionLabelUsing(function ($value) {
                                                $item = \App\Models\Item::find($value);
                                                return $item ? "{$item->item_code} - {$item->name} ({$item->unit})" : (string) $value;
                                            })
                                            ->searchable()
                                            ->required()
                                            ->live()
                                            ->columnSpan(1),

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
