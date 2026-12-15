<?php

namespace App\Filament\Resources\Projects\RelationManagers;

use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class ProjectConsumableItemsRelationManager extends RelationManager
{
    protected static string $relationship = 'doOutConsumableItems';
    protected static ?string $title = 'Histori Barang Terkirim ke Proyek';

    public function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('row_index')->label('No.')->rowIndex(),
                TextColumn::make('deliveryOrderOut.do_number')
                    ->label('No. Surat Jalan')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('item.item_code')
                    ->label('Kode Item')
                    ->searchable(),
                TextColumn::make('item.name')
                    ->label('Nama Barang')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('qty_dispatched')
                    ->label('Jumlah Terkirim')
                    ->numeric(),
                TextColumn::make('qty_returned')
                    ->label('Dikembalikan (Sisa)')
                    ->numeric(),
                TextColumn::make('item.unit')
                    ->label('Satuan'),
                TextColumn::make('deliveryOrderOut.do_date')
                    ->label('Tgl Kirim')
                    ->date('d M Y')
                    ->sortable(),
            ])
            ->defaultSort('id', 'desc');
    }
}
