<?php

namespace App\Filament\Resources\DeliveryOrderOuts\Tables;

use Filament\Actions\Action;
use Filament\Actions\ViewAction;
use Filament\Infolists\Components\RepeatableEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class DeliveryOrderOutsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('do_number')
                    ->label('No. DO Out')
                    ->searchable()
                    ->sortable()
                    ->weight('bold'),
                TextColumn::make('sourceWarehouse.name')
                    ->label('Gudang Asal')
                    ->sortable(),
                TextColumn::make('project.name')
                    ->label('Proyek')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('recipient_name')
                    ->label('Penerima Site')
                    ->searchable(),
                TextColumn::make('do_date')
                    ->label('Tgl Kirim')
                    ->date('d M Y')
                    ->sortable(),
                TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'dispatched' => 'warning',
                        'partially_returned' => 'info',
                        'fully_returned' => 'success',
                        default => 'gray',
                    })
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'dispatched' => 'Terkirim (Di Site)',
                        'partially_returned' => 'Kembali Sebagian',
                        'fully_returned' => 'Kembali Lengkap',
                        default => $state,
                    }),
                TextColumn::make('tool_items_count')
                    ->label('Jumlah Alat')
                    ->counts('toolItems')
                    ->badge()
                    ->color('primary'),
                TextColumn::make('consumable_items_count')
                    ->label('Jenis Material')
                    ->counts('consumableItems')
                    ->badge()
                    ->color('info'),
                TextColumn::make('dispatcher.name')
                    ->label('Dispatcher')
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->options([
                        'dispatched' => 'Terkirim (Di Site)',
                        'partially_returned' => 'Kembali Sebagian',
                        'fully_returned' => 'Kembali Lengkap',
                    ]),
                SelectFilter::make('source_warehouse_id')
                    ->label('Gudang Asal')
                    ->relationship('sourceWarehouse', 'name'),
                SelectFilter::make('project_id')
                    ->label('Proyek')
                    ->relationship('project', 'name'),
            ])
            ->recordActions([
                ViewAction::make()
                    ->label('Detail')
                    ->icon(Heroicon::OutlinedEye)
                    ->infolist([
                        Section::make('Informasi DO Out')
                            ->columns(2)
                            ->schema([
                                TextEntry::make('do_number')->label('Nomor DO Out'),
                                TextEntry::make('status')->label('Status')->badge(),
                                TextEntry::make('sourceWarehouse.name')->label('Gudang Asal'),
                                TextEntry::make('project.name')->label('Proyek Tujuan'),
                                TextEntry::make('do_date')->label('Tanggal Pengiriman')->date('d M Y'),
                                TextEntry::make('recipient_name')->label('Penerima'),
                                TextEntry::make('dispatcher.name')->label('Petugas Pengirim'),
                                TextEntry::make('notes')->label('Catatan')->placeholder('-')->columnSpanFull(),
                            ]),
                        Section::make('Alat / Mesin')
                            ->schema([
                                RepeatableEntry::make('toolItems')
                                    ->hiddenLabel()
                                    ->columns(3)
                                    ->schema([
                                        TextEntry::make('toolAsset.asset_tag')->label('Asset Tag'),
                                        TextEntry::make('toolAsset.item.name')->label('Nama Alat'),
                                        TextEntry::make('status')->label('Status'),
                                    ]),
                            ]),
                        Section::make('Material Consumable')
                            ->schema([
                                RepeatableEntry::make('consumableItems')
                                    ->hiddenLabel()
                                    ->columns(4)
                                    ->schema([
                                        TextEntry::make('item.item_code')->label('Kode'),
                                        TextEntry::make('item.name')->label('Nama Material'),
                                        TextEntry::make('qty_dispatched')->label('Qty Dikirim'),
                                        TextEntry::make('qty_returned')->label('Qty Kembali'),
                                    ]),
                            ]),
                    ]),
                Action::make('create_return')
                    ->label('Proses Return')
                    ->icon(Heroicon::OutlinedArrowUturnLeft)
                    ->color('warning')
                    ->url(fn ($record) => \App\Filament\Resources\DeliveryOrderReturns\DeliveryOrderReturnResource::getUrl('create') . '?do_out_id=' . $record->id)
                    ->visible(fn ($record) => in_array($record->status, ['dispatched', 'partially_returned'])),
                Action::make('print_pdf')
                    ->label('Cetak PDF')
                    ->icon(Heroicon::OutlinedPrinter)
                    ->color('info')
                    ->url(fn ($record) => route('pdf.delivery-order-out', $record))
                    ->openUrlInNewTab(),
            ])
            ->defaultSort('do_date', 'desc');
    }
}
