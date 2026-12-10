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
                    ->required()
                    ->unique(ignoreRecord: true)
                    ->maxLength(255),
                TextInput::make('name')
                    ->label('Nama Gudang')
                    ->required()
                    ->maxLength(255),
                Select::make('type')
                    ->label('Tipe Gudang')
                    ->options([
                        'main' => 'Gudang Fisik Utama',
                        'temporary' => 'Gudang Transit / Pembelian Lapangan',
                        'site' => 'Virtual / Proyek',
                    ])
                    ->default('main')
                    ->required(),
                Textarea::make('address')
                    ->label('Alamat')
                    ->rows(3)
                    ->columnSpanFull(),
            ]);
    }
}
