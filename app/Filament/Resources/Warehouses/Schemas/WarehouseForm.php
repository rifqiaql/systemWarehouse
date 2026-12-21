<?php

namespace App\Filament\Resources\Warehouses\Schemas;

use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class WarehouseForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('code')
                    ->label('Kode Gudang')
                    ->placeholder('Contoh: GD-1')
                    ->required()
                    ->unique(ignoreRecord: true)
                    ->maxLength(255),
                TextInput::make('name')
                    ->label('Nama Gudang')
                    ->placeholder('Contoh: Gudang Utama Jakarta')
                    ->required()
                    ->maxLength(255),
                Select::make('type')
                    ->label('Tipe Gudang')
                    ->placeholder('Pilih tipe fisik gudang...')
                    ->options([
                        'building' => 'Bangunan',
                        'container' => 'Kontainer',
                        'semi_building' => 'Semi-Bangunan',
                    ])
                    ->default('building')
                    ->required(),
                Textarea::make('address')
                    ->label('Alamat')
                    ->placeholder('Contoh: Jl. Raya Industri No. 10, Surabaya')
                    ->rows(3)
                    ->columnSpanFull(),
            ]);
    }
}
