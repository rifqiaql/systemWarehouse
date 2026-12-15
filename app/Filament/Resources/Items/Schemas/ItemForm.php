<?php

namespace App\Filament\Resources\Items\Schemas;

use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use App\Models\Item;
use Filament\Schemas\Schema;

class ItemForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('item_code')
                    ->label('Kode Item')
                    ->required()
                    ->unique(ignoreRecord: true)
                    ->maxLength(255),
                TextInput::make('name')
                    ->label('Nama Item / Material')
                    ->required()
                    ->maxLength(255),
                Select::make('type')
                    ->label('Tipe Item')
                    ->options([
                        'consumable' => 'Consumable (Bahan Habis Pakai)',
                        'tools' => 'Tools',
                        'machinery' => 'Machinery',
                        'sparepart' => 'Sparepart',
                    ])
                    ->required()
                    ->disabled(fn (?Item $record): bool => $record?->hasOperationalRecords() ?? false)
                    ->helperText('Tipe terkunci setelah item dipakai pada stok atau transaksi agar histori tetap konsisten.')
                    ->live(),
                TextInput::make('unit')
                    ->label('Satuan')
                    ->placeholder('Pcs, Unit, Box, Pasang, Kaleng, dll.')
                    ->required()
                    ->maxLength(50),
                TextInput::make('minimum_stock')
                    ->label('Stok Minimum')
                    ->numeric()
                    ->default(0)
                    ->required()
                    ->helperText('Batas peringatan restock'),
                Textarea::make('description')
                    ->label('Deskripsi')
                    ->rows(3)
                    ->columnSpanFull(),
            ]);
    }
}
