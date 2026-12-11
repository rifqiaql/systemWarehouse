<?php

namespace App\Filament\Resources\WarehouseTransfers\Schemas;

use App\Models\ConsumableStock;
use App\Models\ToolAsset;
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

                Grid::make(2)
                    ->columnSpanFull()
                    ->components([
                        Section::make('Daftar Alat / Mesin yang Dimutasi')
                            ->description('Unit alat yang akan dipindahkan lokasi fisiknya ke gudang tujuan')
                            ->columnSpan(1)
                            ->components([
                                Repeater::make('toolItems')
                                    ->relationship('toolItems')
                                    ->label('Alat / Mesin')
                                    ->addActionLabel('Tambah Alat Mutasi')
                                    ->components([
                                        Select::make('tool_asset_id')
                                            ->label('Pilih Unit Alat')
                                            ->placeholder(fn ($get) => ($get('source_warehouse_id', true) ?? $get('../../source_warehouse_id'))
                                                ? 'Pilih alat...'
                                                : 'Pilih Gudang Asal Terlebih Dahulu')
                                            ->disabled(fn ($get) => ! ($get('source_warehouse_id', true) ?? $get('../../source_warehouse_id')))
                                            ->options(function ($get, $state) {
                                                $sourceId = $get('source_warehouse_id', true) ?? $get('../../source_warehouse_id');
                                                if (! $sourceId && ! $state) {
                                                    return [];
                                                }

                                                return ToolAsset::with('item')
                                                    ->where('ownership_type', 'owned')
                                                    ->where(function ($query) use ($sourceId, $state) {
                                                        if ($sourceId) {
                                                            $query->where('current_warehouse_id', $sourceId)
                                                                ->where('current_status', 'available');
                                                        }
                                                        if ($state) {
                                                            $query->orWhere('id', $state);
                                                        }
                                                    })
                                                    ->get()
                                                    ->mapWithKeys(function ($tool) {
                                                        $label = "{$tool->asset_tag} - " . ($tool->item?->name ?? 'Tool');
                                                        if ($tool->serial_number) {
                                                            $label .= " [SN: {$tool->serial_number}]";
                                                        }

                                                        return [$tool->id => $label];
                                                    });
                                            })
                                            ->getOptionLabelUsing(function ($value) {
                                                $tool = ToolAsset::with('item')
                                                    ->where('ownership_type', 'owned')
                                                    ->find($value);
                                                if (! $tool) {
                                                    return (string) $value;
                                                }

                                                $label = "{$tool->asset_tag} - " . ($tool->item?->name ?? 'Tool');
                                                if ($tool->serial_number) {
                                                    $label .= " [SN: {$tool->serial_number}]";
                                                }

                                                return $label;
                                            })
                                            ->searchable()
                                            ->required(),
                                    ])
                                    ->defaultItems(0),
                            ]),

                        Section::make('Daftar Material yang Dimutasi')
                            ->description('Material consumable yang dipotong dari gudang asal dan ditambahkan ke gudang tujuan')
                            ->columnSpan(1)
                            ->components([
                                Repeater::make('consumableItems')
                                    ->relationship('consumableItems')
                                    ->label('Material Consumable')
                                    ->addActionLabel('Tambah Material Mutasi')
                                    ->columns(2)
                                    ->components([
                                        Select::make('item_id')
                                            ->label('Pilih Material')
                                            ->placeholder(fn ($get) => ($get('source_warehouse_id', true) ?? $get('../../source_warehouse_id'))
                                                ? 'Pilih material...'
                                                : 'Pilih Gudang Asal Terlebih Dahulu')
                                            ->disabled(fn ($get) => ! ($get('source_warehouse_id', true) ?? $get('../../source_warehouse_id')))
                                            ->options(function ($get, $state) {
                                                $sourceId = $get('source_warehouse_id', true) ?? $get('../../source_warehouse_id');
                                                if (! $sourceId && ! $state) {
                                                    return [];
                                                }

                                                $stocks = ConsumableStock::with('item')
                                                    ->where('warehouse_id', $sourceId)
                                                    ->where('quantity', '>', 0)
                                                    ->get();

                                                $options = $stocks->mapWithKeys(function ($stock) {
                                                    $name = $stock->item?->name ?? 'Item';
                                                    $unit = $stock->item?->unit ?? 'Unit';

                                                    return [$stock->item_id => "{$name} (Stok Asal: {$stock->quantity} {$unit})"];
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
                                                $stock = ConsumableStock::where('warehouse_id', $sourceId)->where('item_id', $itemId)->first();

                                                return $stock?->quantity ?? 1;
                                            })
                                            ->helperText(function ($get) {
                                                $sourceId = $get('source_warehouse_id', true) ?? $get('../../source_warehouse_id');
                                                $itemId = $get('item_id');
                                                if (! $sourceId || ! $itemId) {
                                                    return null;
                                                }
                                                $stock = ConsumableStock::where('warehouse_id', $sourceId)->where('item_id', $itemId)->first();

                                                return $stock ? "Maksimum: {$stock->quantity}" : null;
                                            })
                                            ->required()
                                            ->columnSpan(1),
                                    ])
                                    ->defaultItems(0),
                            ]),
                    ]),
            ]);
    }
}
