<?php

namespace App\Filament\Resources\DeliveryOrderOuts\Schemas;

use App\Models\ConsumableStock;
use App\Models\Project;
use App\Models\ToolAsset;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Grid;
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

                Grid::make(2)
                    ->columnSpanFull()
                    ->components([
                        Section::make('Daftar Alat / Mesin')
                            ->description('Peralatan fisik yang akan dilacak status peminjamannya')
                            ->columnSpan(1)
                            ->components([
                                Repeater::make('toolItems')
                                    ->relationship('toolItems')
                                    ->label('Alat / Mesin')
                                    ->addActionLabel('Tambah Alat')
                                    ->components([
                                        Select::make('tool_asset_id')
                                            ->label('Pilih Unit Alat')
                                            ->placeholder(fn ($get) => ($get('source_warehouse_id', true) ?? $get('../../source_warehouse_id'))
                                                ? 'Pilih unit alat...'
                                                : 'Pilih Gudang Asal Terlebih Dahulu')
                                            ->disabled(fn ($get) => ! ($get('source_warehouse_id', true) ?? $get('../../source_warehouse_id')))
                                            ->options(function ($get, $state) {
                                                $warehouseId = $get('source_warehouse_id', true) ?? $get('../../source_warehouse_id');
                                                if (! $warehouseId && ! $state) {
                                                    return [];
                                                }

                                                return ToolAsset::with('item')
                                                    ->where('ownership_type', 'owned')
                                                    ->where(function ($query) use ($warehouseId, $state) {
                                                        if ($warehouseId) {
                                                            $query->where('current_warehouse_id', $warehouseId)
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
                                            ->disableOptionsWhenSelectedInSiblingRepeaterItems()
                                            ->required(),
                                    ])
                                    ->defaultItems(0),
                            ]),

                        Section::make('Daftar Material Habis Pakai')
                            ->description('Material consumable yang akan dipotong langsung dari stok gudang')
                            ->columnSpan(1)
                            ->components([
                                Repeater::make('consumableItems')
                                    ->relationship('consumableItems')
                                    ->label('Material Consumable')
                                    ->addActionLabel('Tambah Material')
                                    ->columns(2)
                                    ->components([
                                        Select::make('item_id')
                                            ->label('Pilih Material')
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
                                                    ->get();

                                                $options = $stocks->mapWithKeys(function ($stock) {
                                                    $name = $stock->item?->name ?? 'Item';
                                                    $unit = $stock->item?->unit ?? 'Unit';

                                                    return [$stock->item_id => "{$name} (Sisa: {$stock->quantity} {$unit})"];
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
                                                $stock = ConsumableStock::where('warehouse_id', $warehouseId)->where('item_id', $itemId)->first();

                                                return $stock?->quantity ?? 1;
                                            })
                                            ->helperText(function ($get) {
                                                $warehouseId = $get('source_warehouse_id', true) ?? $get('../../source_warehouse_id');
                                                $itemId = $get('item_id');
                                                if (! $warehouseId || ! $itemId) {
                                                    return null;
                                                }
                                                $stock = ConsumableStock::where('warehouse_id', $warehouseId)->where('item_id', $itemId)->first();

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
