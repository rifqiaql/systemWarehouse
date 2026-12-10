<?php

namespace App\Filament\Resources\WarehouseTransfers\Tables;

use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class WarehouseTransfersTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('transfer_number')
                    ->label('No. Transfer')
                    ->searchable()
                    ->sortable()
                    ->weight('bold'),
                TextColumn::make('sourceWarehouse.name')
                    ->label('Gudang Asal')
                    ->sortable()
                    ->badge()
                    ->color('warning'),
                TextColumn::make('destinationWarehouse.name')
                    ->label('Gudang Tujuan')
                    ->sortable()
                    ->badge()
                    ->color('success'),
                TextColumn::make('transfer_date')
                    ->label('Tgl Mutasi')
                    ->date('d M Y')
                    ->sortable(),
                TextColumn::make('tool_items_count')
                    ->label('Unit Alat')
                    ->counts('toolItems')
                    ->badge()
                    ->color('primary'),
                TextColumn::make('consumable_items_count')
                    ->label('Jenis Material')
                    ->counts('consumableItems')
                    ->badge()
                    ->color('info'),
                TextColumn::make('user.name')
                    ->label('Petugas Mutasi')
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('source_warehouse_id')
                    ->label('Gudang Asal')
                    ->relationship('sourceWarehouse', 'name'),
                SelectFilter::make('destination_warehouse_id')
                    ->label('Gudang Tujuan')
                    ->relationship('destinationWarehouse', 'name'),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ])
            ->defaultSort('transfer_date', 'desc');
    }
}
