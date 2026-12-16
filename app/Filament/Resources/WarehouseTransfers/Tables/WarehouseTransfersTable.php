<?php

namespace App\Filament\Resources\WarehouseTransfers\Tables;

use Filament\Actions\ViewAction;
use Filament\Infolists\Components\RepeatableEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class WarehouseTransfersTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn ($query) => $query->with([
                'sourceWarehouse',
                'destinationWarehouse',
                'user',
                'consumableItems.item',
            ]))
            ->columns([
                TextColumn::make('row_index')->label('No.')->rowIndex(),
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
                TextColumn::make('consumable_items_count')
                    ->label('Baris Item')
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
            ->recordAction('view')
            ->recordUrl(null)
            ->recordActions([
                ViewAction::make()
                    ->label('Detail')
                    ->icon(Heroicon::OutlinedEye)
                    ->infolist([
                        Section::make('Informasi Mutasi')
                            ->columns(2)
                            ->schema([
                                TextEntry::make('transfer_number')->label('Nomor Mutasi'),
                                TextEntry::make('transfer_date')->label('Tanggal Mutasi')->date('d M Y'),
                                TextEntry::make('sourceWarehouse.name')->label('Gudang Asal'),
                                TextEntry::make('destinationWarehouse.name')->label('Gudang Tujuan'),
                                TextEntry::make('user.name')->label('Petugas'),
                                TextEntry::make('notes')->label('Catatan')->placeholder('-')->columnSpanFull(),
                            ]),
                        Section::make('Rincian Barang yang Dipindahkan')
                            ->description('Jumlah dicatat dalam satuan barang; setiap baris menunjukkan lokasi asal dan tujuan.')
                            ->schema([
                                RepeatableEntry::make('consumableItems')
                                    ->hiddenLabel()
                                    ->columns(3)
                                    ->schema([
                                        TextEntry::make('item.item_code')->label('Kode SP'),
                                        TextEntry::make('item.name')->label('Nama Barang'),
                                        TextEntry::make('item.type')
                                            ->label('Kategori')
                                            ->badge()
                                            ->formatStateUsing(fn (?string $state): string => match ($state) {
                                                'machinery' => 'Machinery',
                                                'tools' => 'Tools',
                                                'consumable' => 'Consumable',
                                                'sparepart' => 'Sparepart',
                                                default => $state ?? '-',
                                            }),
                                        TextEntry::make('quantity')->label('Jumlah'),
                                        TextEntry::make('item.unit')->label('Satuan'),
                                        TextEntry::make('source_location')->label('Sublokasi Asal')->placeholder('Umum'),
                                        TextEntry::make('destination_location')->label('Sublokasi Tujuan')->placeholder('Umum'),
                                    ]),
                            ]),
                    ]),
            ])
            ->toolbarActions([])
            ->defaultSort('transfer_date', 'desc');
    }
}
