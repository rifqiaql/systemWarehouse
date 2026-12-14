<?php

namespace App\Filament\Resources\GoodsReceipts\Tables;

use Filament\Actions\ViewAction;
use Filament\Infolists\Components\RepeatableEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class GoodsReceiptsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('receipt_number')
                    ->label('No. Barang Masuk')
                    ->searchable()
                    ->sortable()
                    ->weight('bold'),
                TextColumn::make('received_at')
                    ->label('Tgl Diterima')
                    ->date('d M Y')
                    ->sortable(),
                TextColumn::make('warehouse.name')
                    ->label('Gudang Penerima')
                    ->sortable(),
                TextColumn::make('supplier_name')
                    ->label('Pemasok / Sumber')
                    ->placeholder('-')
                    ->searchable(),
                TextColumn::make('supplier_reference')
                    ->label('No. Referensi')
                    ->placeholder('-')
                    ->toggleable(),
                TextColumn::make('tool_items_count')
                    ->label('Unit Alat')
                    ->counts('toolItems')
                    ->badge()
                    ->color('warning'),
                TextColumn::make('consumable_items_count')
                    ->label('Baris Material')
                    ->counts('consumableItems')
                    ->badge()
                    ->color('info'),
                TextColumn::make('receiver.name')
                    ->label('Petugas Penerima')
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('warehouse_id')
                    ->label('Gudang Penerima')
                    ->relationship('warehouse', 'name'),
            ])
            ->recordAction('view')
            ->recordUrl(null)
            ->recordActions([
                ViewAction::make()
                    ->label('Detail')
                    ->icon(Heroicon::OutlinedEye)
                    ->infolist([
                        Section::make('Informasi Penerimaan')
                            ->columns(2)
                            ->schema([
                                TextEntry::make('receipt_number')->label('Nomor Barang Masuk'),
                                TextEntry::make('received_at')->label('Tanggal Diterima')->date('d M Y'),
                                TextEntry::make('warehouse.name')->label('Gudang Penerima'),
                                TextEntry::make('receiver.name')->label('Petugas Penerima'),
                                TextEntry::make('supplier_name')->label('Pemasok / Sumber')->placeholder('-'),
                                TextEntry::make('supplier_reference')->label('No. Invoice / Surat Pemasok')->placeholder('-'),
                                TextEntry::make('notes')->label('Catatan')->placeholder('-')->columnSpanFull(),
                            ]),
                        Section::make('Material Consumable')
                            ->schema([
                                RepeatableEntry::make('consumableItems')
                                    ->hiddenLabel()
                                    ->columns(4)
                                    ->schema([
                                        TextEntry::make('item.item_code')->label('Kode Item'),
                                        TextEntry::make('item.name')->label('Material'),
                                        TextEntry::make('qty_received')->label('Jumlah Diterima'),
                                        TextEntry::make('item.unit')->label('Satuan'),
                                    ]),
                            ]),
                        Section::make('Unit Alat & Mesin')
                            ->schema([
                                RepeatableEntry::make('toolItems')
                                    ->hiddenLabel()
                                    ->columns(4)
                                    ->schema([
                                        TextEntry::make('item.item_code')->label('Kode Item'),
                                        TextEntry::make('item.name')->label('Alat / Mesin'),
                                        TextEntry::make('toolAsset.asset_tag')->label('Asset Tag'),
                                        TextEntry::make('toolAsset.serial_number')->label('Nomor Seri')->placeholder('-'),
                                    ]),
                            ]),
                    ]),
            ])
            ->defaultSort('received_at', 'desc');
    }
}
