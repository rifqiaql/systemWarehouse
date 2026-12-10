<?php

namespace App\Filament\Resources\Projects\RelationManagers;

use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class ProjectToolItemsRelationManager extends RelationManager
{
    protected static string $relationship = 'doOutToolItems';
    protected static ?string $title = 'Histori Alat / Mesin Terkirim ke Proyek';

    public function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('deliveryOrderOut.do_number')
                    ->label('No. Surat Jalan')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('toolAsset.asset_tag')
                    ->label('Asset Tag')
                    ->searchable()
                    ->sortable()
                    ->weight('bold'),
                TextColumn::make('toolAsset.item.name')
                    ->label('Nama Alat / Mesin')
                    ->searchable(),
                TextColumn::make('deliveryOrderOut.do_date')
                    ->label('Tgl Kirim')
                    ->date('d M Y')
                    ->sortable(),
                TextColumn::make('status')
                    ->label('Status di Lapangan')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'on_site' => 'warning',
                        'returned' => 'success',
                        'lost_damaged' => 'danger',
                        default => 'gray',
                    })
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'on_site' => 'Di Site / Masih Dipakai',
                        'returned' => 'Sudah Dikembalikan',
                        'lost_damaged' => 'Hilang / Rusak',
                        default => $state,
                    }),
            ])
            ->defaultSort('id', 'desc');
    }
}
