<?php

namespace App\Filament\Resources\DeliveryOrderReturns\Tables;

use Filament\Actions\Action;
use Filament\Actions\ViewAction;
use Filament\Infolists\Components\RepeatableEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Grouping\Group;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use App\Models\DeliveryOrderOut;

class DeliveryOrderReturnsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn ($query) => $query->with(['deliveryOrderOut.project', 'destinationWarehouse', 'receiver']))
            ->columns([
                TextColumn::make('row_index')->label('No.')->rowIndex(),
                TextColumn::make('return_number')
                    ->label('No. DO Return')
                    ->searchable()
                    ->sortable()
                    ->weight('bold'),
                TextColumn::make('return_sequence')
                    ->label('Urutan Return')
                    ->formatStateUsing(fn (?int $state): string => $state ? "Return ke-{$state}" : '-')
                    ->sortable(),
                TextColumn::make('deliveryOrderOut.do_number')
                    ->label('Ref. DO Out')
                    ->searchable()
                    ->sortable()
                    ->badge()
                    ->color('primary'),
                TextColumn::make('deliveryOrderOut.project_sequence')
                    ->label('Urutan DO Proyek')
                    ->formatStateUsing(fn (?int $state): string => $state ? "DO ke-{$state}" : '-')
                    ->sortable(),
                TextColumn::make('destinationWarehouse.name')
                    ->label('Gudang Penerima')
                    ->sortable(),
                TextColumn::make('sender_name')
                    ->label('Pengirim (Site)')
                    ->searchable(),
                TextColumn::make('return_date')
                    ->label('Tgl Kembali')
                    ->date('d M Y')
                    ->sortable(),
                TextColumn::make('consumable_items_count')
                    ->label('Baris Item')
                    ->counts('consumableItems')
                    ->badge()
                    ->color('info'),
                TextColumn::make('receiver.name')
                    ->label('Penerima Gudang')
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('destination_warehouse_id')
                    ->label('Gudang Penerima')
                    ->relationship('destinationWarehouse', 'name'),
            ])
            ->recordAction('view')
            ->recordUrl(null)
            ->recordActions([
                ViewAction::make()
                    ->label('Detail')
                    ->icon(Heroicon::OutlinedEye)
                    ->infolist([
                        Section::make('Informasi DO Return')
                            ->columns(2)
                            ->schema([
                                TextEntry::make('return_number')->label('Nomor DO Return'),
                                TextEntry::make('deliveryOrderOut.do_number')->label('Referensi DO Out'),
                                TextEntry::make('deliveryOrderOut.project.name')->label('Proyek'),
                                TextEntry::make('deliveryOrderOut.project_sequence')
                                    ->label('Urutan DO di Proyek')
                                    ->formatStateUsing(fn (?int $state): string => $state ? "DO ke-{$state}" : '-'),
                                TextEntry::make('return_sequence')
                                    ->label('Urutan Return untuk DO Ini')
                                    ->formatStateUsing(fn (?int $state): string => $state ? "Return ke-{$state}" : '-'),
                                TextEntry::make('destinationWarehouse.name')->label('Gudang Penerima'),
                                TextEntry::make('return_date')->label('Tanggal Kembali')->date('d M Y'),
                                TextEntry::make('sender_name')->label('Pengirim dari Site'),
                                TextEntry::make('receiver.name')->label('Petugas Penerima'),
                                TextEntry::make('notes')->label('Catatan')->placeholder('-')->columnSpanFull(),
                            ]),
                        Section::make('Barang Berdasarkan Kuantitas')
                            ->schema([
                                RepeatableEntry::make('consumableItems')
                                    ->hiddenLabel()
                                    ->columns(6)
                                    ->schema([
                                        TextEntry::make('deliveryOrderOutItem.item.item_code')->label('Kode'),
                                        TextEntry::make('deliveryOrderOutItem.item.name')->label('Nama Barang'),
                                        TextEntry::make('qty_returned')->label('Qty Kembali'),
                                        TextEntry::make('return_condition')->label('Kondisi')->badge()->formatStateUsing(fn (?string $state) => $state === 'damaged' ? 'Rusak' : 'Baik'),
                                        TextEntry::make('storage_location')->label('Sublokasi Tujuan')->placeholder('Umum'),
                                        TextEntry::make('deliveryOrderOutItem.item.unit')->label('Satuan'),
                                    ]),
                            ]),
                    ]),
                Action::make('print_pdf')
                    ->label('Cetak PDF')
                    ->icon(Heroicon::OutlinedPrinter)
                    ->color('info')
                    ->url(fn ($record) => route('pdf.delivery-order-return', $record))
                    ->openUrlInNewTab(),
            ])
            ->groups([
                Group::make('deliveryOrderOut.project.name')
                    ->label('Proyek')
                    ->collapsible()
                    ->getTitleFromRecordUsing(fn ($record): string => $record->deliveryOrderOut?->project?->name ?? 'Tanpa Proyek'),
            ])
            ->defaultGroup('deliveryOrderOut.project.name')
            ->defaultSort(fn (Builder $query, string $direction): Builder => $query
                ->orderBy(
                    DeliveryOrderOut::query()
                        ->select('project_sequence')
                        ->whereColumn('delivery_orders_out.id', 'delivery_order_returns.do_out_id'),
                    $direction,
                )
                ->orderBy('return_sequence', $direction));
    }
}
