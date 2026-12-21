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
            ->modifyQueryUsing(fn ($query) => $query->with(['warehouse', 'receiver']))
            ->columns([
                TextColumn::make('row_index')->label('No.')->rowIndex(),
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
                TextColumn::make('items_count')
                    ->label('Baris Item')
                    ->counts('items')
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
                        Section::make('Barang Masuk (Kuantitas)')
                            ->schema([
                                RepeatableEntry::make('items')
                                    ->hiddenLabel()
                                    ->columns(5)
                                    ->schema([
                                        TextEntry::make('item.item_code')->label('Kode Item'),
                                        TextEntry::make('item.name')->label('Barang'),
                                        TextEntry::make('qty_received')->label('Jumlah Diterima'),
                                        TextEntry::make('storage_location')->label('Sublokasi')->placeholder('Umum'),
                                        TextEntry::make('condition')->label('Kondisi')->badge()->formatStateUsing(fn (?string $state) => $state === 'damaged' ? 'Rusak' : 'Baik'),
                                        TextEntry::make('item.unit')->label('Satuan'),
                                    ]),
                            ]),
                    ]),
            ])
            ->defaultSort('received_at', 'desc');
    }
}
