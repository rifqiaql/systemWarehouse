<?php

namespace App\Filament\Resources\Warehouses\Tables;

use Filament\Actions\ViewAction;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Infolists\Components\RepeatableEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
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
            ->recordAction('view')
            ->recordUrl(null)
            ->recordActions([
                ViewAction::make()
                    ->label('Detail')
                    ->infolist([
                        Section::make('Informasi Gudang')
                            ->columns(2)
                            ->schema([
                                TextEntry::make('code')->label('Kode Gudang'),
                                TextEntry::make('name')->label('Nama Gudang'),
                                TextEntry::make('type')->label('Tipe')->badge(),
                                TextEntry::make('address')->label('Alamat')->placeholder('-')->columnSpanFull(),
                            ]),
                        Section::make('Stok Material Consumable')
                            ->schema([
                                RepeatableEntry::make('consumableStocks')
                                    ->hiddenLabel()
                                    ->state(fn ($record) => $record->consumableStocks->where('quantity', '>', 0)->values())
                                    ->columns(3)
                                    ->placeholder('Belum ada stok consumable di gudang ini.')
                                    ->schema([
                                        TextEntry::make('item.item_code')->label('Kode'),
                                        TextEntry::make('item.name')->label('Material'),
                                        TextEntry::make('quantity')->label('Jumlah'),
                                    ]),
                            ]),
                        Section::make('Unit Alat & Mesin')
                            ->schema([
                                RepeatableEntry::make('toolAssets')
                                    ->hiddenLabel()
                                    ->state(fn ($record) => $record->toolAssets->where('ownership_type', 'owned')->values())
                                    ->columns(4)
                                    ->placeholder('Belum ada unit alat milik perusahaan di gudang ini.')
                                    ->schema([
                                        TextEntry::make('asset_tag')->label('Asset Tag'),
                                        TextEntry::make('item.name')->label('Nama Alat'),
                                        TextEntry::make('current_status')->label('Status')->badge(),
                                        TextEntry::make('currentProject.name')->label('Proyek Aktif')->placeholder('-'),
                                    ]),
                            ]),
                    ]),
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
