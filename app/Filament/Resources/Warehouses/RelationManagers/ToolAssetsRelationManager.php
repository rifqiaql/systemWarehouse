<?php

namespace App\Filament\Resources\Warehouses\RelationManagers;

use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class ToolAssetsRelationManager extends RelationManager
{
    protected static string $relationship = 'toolAssets';
    protected static ?string $title = 'Unit Alat & Mesin di Gudang Ini';

    public function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->where('current_status', 'available'))
            ->columns([
                TextColumn::make('asset_tag')
                    ->label('Asset Tag')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('item.name')
                    ->label('Nama Alat')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('serial_number')
                    ->label('Serial Number')
                    ->toggleable(),
                TextColumn::make('ownership_type')
                    ->label('Kepemilikan')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'owned' => 'success',
                        'rented' => 'warning',
                        default => 'gray',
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
                    }),
                TextColumn::make('condition_note')
                    ->label('Catatan Kondisi')
                    ->limit(30)
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->defaultSort('asset_tag');
    }
}
