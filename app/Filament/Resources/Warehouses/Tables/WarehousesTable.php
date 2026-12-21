<?php

namespace App\Filament\Resources\Warehouses\Tables;

use App\Filament\Resources\Warehouses\WarehouseResource;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class WarehousesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('row_index')->label('No.')->rowIndex(),
                TextColumn::make('code')
                    ->label('Kode')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('name')
                    ->label('Nama Gudang')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('type')
                    ->label('Tipe')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'building' => 'success',
                        'container' => 'warning',
                        'semi_building' => 'info',
                        default => 'gray',
                    })
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'building' => 'Bangunan',
                        'container' => 'Kontainer',
                        'semi_building' => 'Semi-Bangunan',
                        default => $state,
                    }),
                TextColumn::make('available_tools_count')
                    ->label('Total Kuantitas Stok Baik')
                    ->badge()
                    ->color('success')
                    ->getStateUsing(fn ($record) => (int) $record->consumableStocks()
                        ->where('condition', 'good')
                        ->sum('quantity'))
                    ->description('Semua kategori barang dengan kondisi baik.'),
                TextColumn::make('consumable_types_count')
                    ->label('Jenis Item Dengan Stok')
                    ->badge()
                    ->color('info')
                    ->getStateUsing(function ($record) {
                        return $record->consumableStocks()->where('quantity', '>', 0)->distinct('item_id')->count('item_id');
                    }),
                TextColumn::make('address')
                    ->label('Alamat')
                    ->limit(40)
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('type')
                    ->label('Tipe')
                    ->options([
                        'building' => 'Bangunan',
                        'container' => 'Kontainer',
                        'semi_building' => 'Semi-Bangunan',
                    ]),
            ])
            ->recordUrl(fn ($record): string => WarehouseResource::getUrl('view', ['record' => $record]))
            ->recordActions([
                Action::make('view')
                    ->label('Detail')
                    ->icon(Heroicon::OutlinedEye)
                    ->url(fn ($record) => WarehouseResource::getUrl('view', ['record' => $record])),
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
