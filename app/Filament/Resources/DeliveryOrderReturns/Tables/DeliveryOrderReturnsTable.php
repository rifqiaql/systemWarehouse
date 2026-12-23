<?php

namespace App\Filament\Resources\DeliveryOrderReturns\Tables;

use Filament\Actions\Action;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Textarea;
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
use App\Models\DeliveryOrderReturn;
use App\Models\Warehouse;

class DeliveryOrderReturnsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn ($query) => $query->with([
                'deliveryOrderOut.project', 'deliveryOrderOut.sourceWarehouse', 'destinationWarehouse', 'receiver',
                'consumableItems.deliveryOrderOutItem.warehouse',
            ]))
            ->columns([
                TextColumn::make('row_index')->label('No.')->rowIndex(),
                TextColumn::make('return_number')
                    ->label('No. DO Return')
                    ->searchable()
                    ->sortable()
                    ->weight('bold'),
                TextColumn::make('status')
                    ->label('Status')
                    ->visible(fn (): bool => DeliveryOrderReturn::arrivalSchemaReady())
                    ->badge()
                    ->formatStateUsing(fn (?string $state): string => match ($state) {
                        'in_transit' => 'Dalam Perjalanan',
                        'received' => 'Tiba di Workshop',
                        'cancelled' => 'Dibatalkan',
                        default => 'Status Lama',
                    })
                    ->color(fn (?string $state): string => match ($state) {
                        'in_transit' => 'warning',
                        'received' => 'success',
                        'cancelled' => 'danger',
                        default => 'gray',
                    })
                    ->sortable(),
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
                TextColumn::make('receiving_warehouses')
                    ->label('Gudang Asal Barang')
                    ->getStateUsing(fn (DeliveryOrderReturn $record): string => $record->receivingWarehousesLabel()),
                TextColumn::make('sender_name')
                    ->label('Pengirim (Site)')
                    ->searchable(),
                TextColumn::make('tanggal_kirim_dari_site')
                    ->label('Tgl Kirim dari Site')
                    ->visible(fn (): bool => DeliveryOrderReturn::arrivalSchemaReady())
                    ->date('d M Y')
                    ->placeholder('Data lama')
                    ->sortable(),
                TextColumn::make('return_date')
                    ->label('Tgl Tiba di Workshop')
                    ->date('d M Y')
                    ->placeholder(fn ($record): string => $record->status === 'in_transit' ? 'Menunggu konfirmasi' : 'Tidak tercatat')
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
                SelectFilter::make('status')
                    ->label('Status DO Return')
                    ->visible(fn (): bool => DeliveryOrderReturn::arrivalSchemaReady())
                    ->options([
                        'in_transit' => 'Dalam Perjalanan',
                        'received' => 'Tiba di Workshop',
                        'cancelled' => 'Dibatalkan',
                    ]),
                SelectFilter::make('source_warehouse')
                    ->label('Gudang Asal Barang')
                    ->options(fn () => Warehouse::query()->orderBy('name')->pluck('name', 'id')->all())
                    ->query(function (Builder $query, array $data): Builder {
                        $warehouseId = $data['value'] ?? null;

                        return $query->when($warehouseId, fn (Builder $query) => $query->where(function (Builder $query) use ($warehouseId): void {
                            $query->whereHas('consumableItems.deliveryOrderOutItem', fn (Builder $line) => $line
                                ->where('warehouse_id', $warehouseId)
                                ->orWhere(fn (Builder $line) => $line->whereNull('warehouse_id')
                                    ->whereHas('deliveryOrderOut', fn (Builder $out) => $out->where('source_warehouse_id', $warehouseId))))
                                ->orWhere(fn (Builder $legacy) => $legacy->where('destination_warehouse_id', $warehouseId)
                                    ->whereDoesntHave('consumableItems.deliveryOrderOutItem.warehouse')
                                    ->whereDoesntHave('deliveryOrderOut.sourceWarehouse'));
                        }));
                    }),
            ])
            ->recordAction('view')
            ->recordUrl(null)
            ->recordActions([
                Action::make('confirm_arrival')
                    ->label('Konfirmasi Tiba di Workshop')
                    ->icon(Heroicon::OutlinedMapPin)
                    ->color('success')
                    ->modalHeading('Konfirmasi Kedatangan Return di Workshop')
                    ->modalDescription('Stok akan ditambahkan kembali setelah barang benar-benar diterima di workshop. Konfirmasi hanya dapat dilakukan satu kali.')
                    ->modalSubmitActionLabel('Konfirmasi Tiba')
                    ->schema([
                        DatePicker::make('return_date')
                            ->label('Tanggal Tiba di Workshop')
                            ->default(today())
                            ->minDate(fn ($record) => $record->tanggal_kirim_dari_site)
                            ->maxDate(today())
                            ->required(),
                        Textarea::make('site_arrival_notes')
                            ->label('Catatan Penerimaan')
                            ->placeholder('Opsional: kondisi atau catatan saat barang diterima.')
                            ->rows(3)
                            ->maxLength(2000),
                    ])
                    ->action(function ($record, array $data): void {
                        app(\App\Services\ProcessDeliveryOrderReturn::class)->handle(
                            $record,
                            (string) $data['return_date'],
                            $data['site_arrival_notes'] ?? null,
                        );

                        \Filament\Notifications\Notification::make()
                            ->title('Kedatangan DO Return dikonfirmasi dan stok diperbarui')
                            ->success()
                            ->send();
                    })
                    ->visible(fn ($record): bool => $record->status === 'in_transit'
                        && $record->return_date === null
                        && auth()->user()?->can('confirmArrival', $record)),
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
                                TextEntry::make('status')
                                    ->label('Status')
                                    ->badge()
                                    ->formatStateUsing(fn (?string $state): string => match ($state) {
                                        'in_transit' => 'Dalam Perjalanan',
                                        'received' => 'Tiba di Workshop',
                                        'cancelled' => 'Dibatalkan',
                                        default => 'Status Lama',
                                    }),
                                TextEntry::make('receiving_warehouses')->label('Gudang Asal Barang')
                                    ->state(fn (DeliveryOrderReturn $record): string => $record->receivingWarehousesLabel()),
                                TextEntry::make('tanggal_kirim_dari_site')->label('Tanggal Kirim dari Site ke Workshop')->date('d M Y')->placeholder('Data lama'),
                                TextEntry::make('return_date')->label('Tanggal Tiba di Workshop')->date('d M Y')->placeholder('Menunggu konfirmasi'),
                                TextEntry::make('site_arrival_notes')->label('Catatan Penerimaan')->placeholder('-')->columnSpanFull(),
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
                                        TextEntry::make('receiving_warehouse')->label('Gudang Asal')
                                            ->state(fn ($record) => $record->deliveryOrderReturn?->receivingWarehouseFor($record)?->name ?? '-'),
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
