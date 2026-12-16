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
                    ->placeholder('Contoh: SP1010680000')
                    ->required()
                    ->unique(ignoreRecord: true)
                    ->disabled(fn (?Item $record): bool => $record?->hasOperationalRecords() ?? false)
                    ->helperText(fn (?Item $record): string => $record?->hasOperationalRecords()
                        ? 'Kode SP terkunci karena item ini sudah digunakan pada stok atau transaksi.'
                        : 'Masukkan kode SP resmi dari daftar perusahaan. Kode harus unik.')
                    ->maxLength(255),
                TextInput::make('name')
                    ->label('Nama Item / Material')
                    ->placeholder('Contoh: Combination Wrench / Kunci Ring Pas — Size: 19 mm')
                    ->required()
                    ->maxLength(255),
                Select::make('type')
                    ->label('Tipe Item')
                    ->placeholder('Pilih kategori barang...')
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
                    ->placeholder('Contoh: Spesifikasi, ukuran, model, atau informasi pembeda barang.')
                    ->rows(3)
                    ->columnSpanFull(),
            ]);
    }
}
