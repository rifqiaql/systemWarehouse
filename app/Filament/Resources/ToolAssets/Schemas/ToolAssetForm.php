<?php

namespace App\Filament\Resources\ToolAssets\Schemas;

use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class ToolAssetForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('item_id')
                    ->label('Master Item Alat / Mesin')
                    ->relationship('item', 'name', fn ($query) => $query->whereIn('type', ['tool', 'tools', 'machinery']))
                    ->searchable()
                    ->preload()
                    ->disabled(fn ($record) => $record !== null)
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
                    ->helperText('Lokasi unit berubah melalui proses DO Out, Return, atau Mutasi Gudang.')
                    ->required(fn ($record) => $record === null)
                    ->disabled(fn ($record) => $record !== null),
            ]);
    }
}
