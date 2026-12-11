<?php

namespace App\Filament\Resources\Warehouses\Tables;

use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class WarehousesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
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
                        'main' => 'success',
                        'temporary' => 'warning',
                        'site' => 'info',
                        default => 'gray',
                    })
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'main' => 'Gudang Utama',
                        'temporary' => 'Transit / Lapangan',
                        'site' => 'Virtual / Proyek',
                        default => $state,
                    }),
                TextColumn::make('available_tools_count')
                    ->label('Alat Available')
                    ->badge()
                    ->color('success')
                    ->getStateUsing(function ($record) {
                        return $record->toolAssets()
                            ->where('ownership_type', 'owned')
                            ->where('current_status', 'available')
                            ->count();
                    }),
                TextColumn::make('consumable_types_count')
                    ->label('Jenis Consumable')
                    ->badge()
                    ->color('info')
                    ->getStateUsing(function ($record) {
                        return $record->consumableStocks()->where('quantity', '>', 0)->count();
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
                        'main' => 'Gudang Utama',
                        'temporary' => 'Transit / Lapangan',
                        'site' => 'Virtual / Proyek',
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
