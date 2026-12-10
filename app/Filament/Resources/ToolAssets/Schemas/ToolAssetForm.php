<?php

namespace App\Filament\Resources\ToolAssets\Schemas;

use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class ToolAssetForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('item_id')
                    ->label('Master Item Alat / Mesin')
                    ->relationship('item', 'name', fn ($query) => $query->where('type', 'tool'))
                    ->searchable()
                    ->preload()
                    ->required(),
                TextInput::make('asset_tag')
                    ->label('Asset Tag / No. Barcode')
                    ->placeholder('Misal: AST-WLD-001')
                    ->required()
                    ->unique(ignoreRecord: true)
                    ->maxLength(255),
                TextInput::make('serial_number')
                    ->label('Nomor Seri (S/N)')
                    ->maxLength(255),
                Select::make('current_warehouse_id')
                    ->label('Lokasi Gudang Saat Ini')
                    ->relationship('currentWarehouse', 'name')
                    ->searchable()
                    ->preload()
                    ->helperText('Kosongkan jika alat sedang berada di Site / Proyek'),
                Select::make('current_status')
                    ->label('Status Unit')
                    ->options([
                        'available' => 'Available (Siap Pakai di Gudang)',
                        'in_use' => 'In Use (Sedang Digunakan di Site)',
                        'maintenance' => 'Maintenance (Dalam Perbaikan)',
                        'scrapped' => 'Scrapped (Afkir / Rusak Total)',
                        'lost' => 'Lost (Hilang)',
                    ])
                    ->default('available')
                    ->required(),
                Select::make('ownership_type')
                    ->label('Kepemilikan')
                    ->options([
                        'owned' => 'Milik Sendiri (Owned)',
                        'rented' => 'Sewa Vendor (Rented)',
                    ])
                    ->default('owned')
                    ->required()
                    ->live(),
                DatePicker::make('rental_end_date')
                    ->label('Tanggal Akhir Sewa')
                    ->visible(fn ($get) => $get('ownership_type') === 'rented'),
                Textarea::make('condition_note')
                    ->label('Catatan Kondisi Fisik')
                    ->rows(3)
                    ->columnSpanFull(),
            ]);
    }
}
