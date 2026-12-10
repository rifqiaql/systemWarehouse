<?php

namespace App\Filament\Resources\ToolAssets\Tables;

use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class ToolAssetsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('asset_tag')
                    ->label('Asset Tag')
                    ->searchable()
                    ->sortable()
                    ->weight('bold'),
                TextColumn::make('item.name')
                    ->label('Nama Alat / Mesin')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('serial_number')
                    ->label('Serial No.')
                    ->searchable()
                    ->toggleable(),
                TextColumn::make('currentWarehouse.name')
                    ->label('Gudang Saat Ini')
                    ->default('Di Luar / Site Proyek')
                    ->sortable(),
                TextColumn::make('ownership_type')
                    ->label('Kepemilikan')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'owned' => 'success',
                        'rented' => 'warning',
                        default => 'gray',
                    })
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'owned' => 'Milik Sendiri',
                        'rented' => 'Sewa Vendor',
                        default => $state,
                    }),
                TextColumn::make('current_status')
                    ->label('Status')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'available' => 'success',
                        'in_use' => 'info',
                        'maintenance' => 'warning',
                        'scrapped' => 'danger',
                        'lost' => 'danger',
                        default => 'gray',
                    })
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'available' => 'Available',
                        'in_use' => 'In Use',
                        'maintenance' => 'Maintenance',
                        'scrapped' => 'Scrapped',
                        'lost' => 'Lost',
                        default => $state,
                    }),
                TextColumn::make('condition_note')
                    ->label('Catatan')
                    ->limit(30)
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('current_status')
                    ->label('Status')
                    ->options([
                        'available' => 'Available',
                        'in_use' => 'In Use',
                        'maintenance' => 'Maintenance',
                        'scrapped' => 'Scrapped',
                        'lost' => 'Lost',
                    ]),
                SelectFilter::make('current_warehouse_id')
                    ->label('Gudang')
                    ->relationship('currentWarehouse', 'name'),
                SelectFilter::make('ownership_type')
                    ->label('Kepemilikan')
                    ->options([
                        'owned' => 'Milik Sendiri',
                        'rented' => 'Sewa Vendor',
                    ]),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
