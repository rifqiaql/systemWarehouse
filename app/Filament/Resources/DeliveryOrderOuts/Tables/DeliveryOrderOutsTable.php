<?php

namespace App\Filament\Resources\DeliveryOrderOuts\Tables;

use Filament\Actions\Action;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Textarea;
use Filament\Infolists\Components\RepeatableEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Grouping\Group;
use Filament\Tables\Table;
use App\Models\DeliveryOrderOut;
use App\Models\InventoryMovement;

class DeliveryOrderOutsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn ($query) => $query->with(['sourceWarehouse', 'project', 'dispatcher', 'consumableItems.warehouse', 'consumableItems.item']))
            ->columns([
                TextColumn::make('row_index')->label('No.')->rowIndex(),
                TextColumn::make('do_number')
                    ->label('No. DO Out')
                    ->searchable()
                    ->sortable()
                    ->weight('bold'),
                TextColumn::make('project_sequence')
                    ->label('Urutan Proyek')
                    ->formatStateUsing(fn (?int $state): string => $state ? "DO ke-{$state}" : '-')
                    ->sortable(),
                TextColumn::make('source_warehouses')
                    ->label('Gudang Asal')
                    ->getStateUsing(fn ($record): string => self::sourceWarehousesLabel($record, true))
                    ->wrap(),
                TextColumn::make('project.name')
                    ->label('Proyek')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('delivery_location')
                    ->label('Lokasi Tujuan')
                    ->searchable()
                    ->limit(40)
                    ->toggleable(),
                TextColumn::make('recipient_name')
                    ->label('Penerima Site')
                    ->searchable(),
                TextColumn::make('do_date')
                    ->label('Tgl Kirim')
                    ->date('d M Y')
                    ->sortable(),
                TextColumn::make('tanggal_tiba_di_site')
                    ->label('Tgl Tiba di Site')
                    ->date('d M Y')
                    ->placeholder('-')
                    ->sortable()
                    ->toggleable(),
                TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'in_transit' => 'warning',
                        'arrived' => 'success',
                        'dispatched' => 'warning', // legacy records retain their original status
                        'partially_returned' => 'info',
                        'fully_returned' => 'success',
                        'cancelled' => 'danger',
                        'closed' => 'gray',
                        default => 'gray',
                    })
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'in_transit' => 'Dalam Perjalanan',
                        'arrived' => 'Tiba di Site',
                        'dispatched' => 'Terkirim (Data Lama)',
                        'partially_returned' => 'Kembali Sebagian',
                        'fully_returned' => 'Kembali Lengkap',
                        'cancelled' => 'Dibatalkan',
                        'closed' => 'Selesai (Pemakaian Dicatat)',
                        default => $state,
                    }),
                TextColumn::make('consumable_items_count')
                    ->label('Baris Item')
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
                        'in_transit' => 'Dalam Perjalanan',
                        'arrived' => 'Tiba di Site',
                        'dispatched' => 'Terkirim (Data Lama)',
                        'partially_returned' => 'Kembali Sebagian',
                        'fully_returned' => 'Kembali Lengkap',
                        'cancelled' => 'Dibatalkan',
                        'closed' => 'Selesai (Pemakaian Dicatat)',
                    ]),
                SelectFilter::make('source_warehouse_id')
                    ->label('Gudang Asal')
                    ->options(fn (): array => \App\Models\Warehouse::query()->orderBy('name')->pluck('name', 'id')->all())
                    ->query(fn ($query, array $data) => filled($data['value'] ?? null)
                        ? $query->whereHas('consumableItems', fn ($lines) => $lines->where('warehouse_id', $data['value']))
                        : $query),
                SelectFilter::make('project_id')
                    ->label('Proyek')
                    ->relationship('project', 'name'),
            ])
            ->recordAction('view')
            ->recordUrl(null)
            ->recordActions([
                ViewAction::make()
                    ->label('Detail')
                    ->icon(Heroicon::OutlinedEye)
                    ->infolist([
                        Section::make('Informasi DO Out')
                            ->columns(2)
                            ->schema([
                                TextEntry::make('do_number')->label('Nomor DO Out'),
                                TextEntry::make('status')
                                    ->label('Status')
                                    ->badge()
                                    ->formatStateUsing(fn (?string $state): string => match ($state) {
                                        'in_transit' => 'Dalam Perjalanan',
                                        'arrived' => 'Tiba di Site',
                                        'dispatched' => 'Terkirim (Data Lama)',
                                        'partially_returned' => 'Kembali Sebagian',
                                        'fully_returned' => 'Kembali Lengkap',
                                        'closed' => 'Selesai (Pemakaian Dicatat)',
                                        default => $state ?? '-',
                                    }),
                                TextEntry::make('source_warehouses')
                                    ->label('Gudang Asal')
                                    ->getStateUsing(fn ($record): string => self::sourceWarehousesLabel($record)),
                                TextEntry::make('project.name')->label('Proyek Tujuan'),
                                TextEntry::make('delivery_location')->label('Lokasi Pengiriman')->placeholder('-')->columnSpanFull(),
                                TextEntry::make('do_date')->label('Tanggal Pengiriman')->date('d M Y'),
                                TextEntry::make('tanggal_tiba_di_site')->label('Tanggal Tiba di Site')->date('d M Y')->placeholder('-'),
                                TextEntry::make('site_arrival_notes')->label('Catatan Kedatangan')->placeholder('-')->columnSpanFull(),
                                TextEntry::make('recipient_name')->label('Penerima'),
                                TextEntry::make('dispatcher.name')->label('Petugas Pengirim'),
                                TextEntry::make('closed_at')
                                    ->label(fn ($record): string => $record->status === 'cancelled' ? 'Tanggal Pembatalan' : 'Tanggal Penyelesaian')
                                    ->dateTime('d M Y H:i')->placeholder('-'),
                                TextEntry::make('closedBy.name')
                                    ->label(fn ($record): string => $record->status === 'cancelled' ? 'Dibatalkan Oleh' : 'Diselesaikan Oleh')
                                    ->placeholder('-'),
                                TextEntry::make('closure_notes')
                                    ->label(fn ($record): string => $record->status === 'cancelled' ? 'Alasan Pembatalan' : 'Catatan Penyelesaian')
                                    ->placeholder('-')->columnSpanFull(),
                                TextEntry::make('notes')->label('Catatan')->placeholder('-')->columnSpanFull(),
                            ]),
                        Section::make('Barang dalam DO')
                            ->schema([
                                RepeatableEntry::make('consumableItems')
                                    ->hiddenLabel()
                                    ->columns(4)
                                    ->state(fn ($record) => $record->consumableItems()
                                        ->selectRaw('do_out_consumable_items.*, ROW_NUMBER() OVER (ORDER BY do_out_consumable_items.id) as line_number')
                                        ->with(['item', 'warehouse', 'deliveryOrderOut.sourceWarehouse'])
                                        ->orderBy('id')
                                        ->get())
                                    ->schema([
                                        TextEntry::make('line_number')->label('No.')->badge()->color('primary'),
                                        TextEntry::make('item.item_code')->label('Kode Item')->weight('bold'),
                                        TextEntry::make('item.name')->label('Nama Barang')->wrap(),
                                        TextEntry::make('warehouse_name')
                                            ->label('Gudang Sumber')
                                            ->getStateUsing(fn ($record): string => self::lineWarehouseName($record)),
                                        TextEntry::make('qty_dispatched')->label('Qty Kirim')->suffix(fn ($record) => ' ' . ($record->item?->unit ?? 'unit')),
                                        TextEntry::make('storage_location')->label('Sublokasi Asal')->placeholder('Umum'),
                                        TextEntry::make('qty_returned')->label('Qty Kembali'),
                                        TextEntry::make('qty_consumed')->label('Qty Terpakai'),
                                        TextEntry::make('qty_lost')->label('Qty Hilang'),
                                    ]),
                            ]),
                    ]),
                Action::make('confirm_arrival')
                    ->label('Konfirmasi Tiba di Site')
                    ->icon(Heroicon::OutlinedMapPin)
                    ->color('success')
                    ->modalHeading('Konfirmasi Kedatangan di Site')
                    ->modalDescription('Simpan tanggal aktual barang tiba di site. Konfirmasi ini hanya dapat dilakukan satu kali.')
                    ->modalSubmitActionLabel('Konfirmasi Tiba')
                    ->schema([
                        DatePicker::make('tanggal_tiba_di_site')
                            ->label('Tanggal Tiba di Site')
                            ->default(today())
                            ->maxDate(today())
                            ->required(),
                        Textarea::make('site_arrival_notes')
                            ->label('Catatan')
                            ->placeholder('Catatan opsional tentang penerimaan barang di site.')
                            ->rows(3)
                            ->maxLength(2000),
                    ])
                    ->action(function (DeliveryOrderOut $record, array $data): void {
                        app(\App\Services\ConfirmDeliveryOrderOutArrival::class)->handle(
                            $record,
                            (string) $data['tanggal_tiba_di_site'],
                            $data['site_arrival_notes'] ?? null,
                        );

                        \Filament\Notifications\Notification::make()
                            ->title('Kedatangan DO dikonfirmasi')
                            ->success()
                            ->send();
                    })
                    ->visible(fn (DeliveryOrderOut $record): bool => $record->status === 'in_transit'
                        && $record->tanggal_tiba_di_site === null
                        && auth()->user()?->can('confirmArrival', $record)),
                Action::make('create_return')
                    ->label('Proses Return')
                    ->icon(Heroicon::OutlinedArrowUturnLeft)
                    ->color('warning')
                    ->url(fn ($record) => \App\Filament\Resources\DeliveryOrderReturns\DeliveryOrderReturnResource::getUrl('create') . '?do_out_id=' . $record->id)
                    ->visible(fn ($record) => in_array($record->status, ['arrived', 'dispatched', 'partially_returned'])),
                Action::make('cancel_do')
                    ->label('Batalkan DO')
                    ->icon(Heroicon::OutlinedXCircle)
                    ->color('danger')
                    ->modalHeading('Batalkan Delivery Order')
                    ->modalDescription('Stok yang dikirim akan dikembalikan ke gudang, sublokasi, dan kondisi asal. DO tetap tersimpan sebagai riwayat pembatalan.')
                    ->modalSubmitActionLabel('Batalkan DO dan Pulihkan Stok')
                    ->schema([
                        Textarea::make('reason')
                            ->label('Alasan Pembatalan')
                            ->placeholder('Contoh: DO salah proyek atau barang belum jadi dikirim.')
                            ->rows(3)
                            ->required()
                            ->maxLength(2000),
                    ])
                    ->action(function ($record, array $data): void {
                        app(\App\Services\CancelDeliveryOrderOut::class)->handle(
                            $record,
                            (string) $data['reason'],
                            (int) auth()->id(),
                        );

                        \Filament\Notifications\Notification::make()
                            ->title('DO dibatalkan dan stok dipulihkan')
                            ->success()
                            ->send();
                    })
                    ->visible(fn ($record): bool => in_array($record->status, ['in_transit', 'dispatched'], true)
                        && auth()->user()?->can('cancel', $record)
                        && ! $record->returns()->exists()),
                Action::make('close_do')
                    ->label('Selesaikan DO')
                    ->icon(Heroicon::OutlinedCheckCircle)
                    ->color('success')
                    ->modalHeading('Selesaikan Delivery Order')
            ->modalDescription('Catat sisa barang yang dipakai atau hilang. Tools dan Machinery hanya dapat dikembalikan melalui DO Return atau dicatat hilang; barang yang tidak kembali tidak ditambahkan ke stok.')
                    ->modalSubmitActionLabel('Selesaikan DO')
                    ->schema(fn ($record): array => array_merge(
                        $record->consumableItems()
                            ->with(['item', 'warehouse'])
                            ->orderBy('id')
                            ->get()
                            ->filter(fn ($line): bool => $line->qty_dispatched > $line->qty_returned)
                            ->flatMap(function ($line) use ($record): array {
                                $remaining = $line->qty_dispatched - $line->qty_returned;
                                $itemLabel = ($line->item?->name ?? 'Barang') . ' — ' . ($line->warehouse?->name ?? $record->sourceWarehouse?->name ?? 'Gudang');
                                $unit = $line->item?->unit ?? 'unit';
                                $fields = [];
                                if (! in_array($line->item?->type, ['tools', 'machinery'], true)) {
                                    $fields[] = TextInput::make("dispositions.{$line->id}.qty_consumed")
                                        ->label("{$itemLabel} — Terpakai (sisa {$remaining} {$unit})")
                                        ->numeric()->integer()->minValue(0)->default($remaining)->required();
                                }
                                $fields[] = TextInput::make("dispositions.{$line->id}.qty_lost")
                                    ->label("{$itemLabel} — Hilang (sisa {$remaining} {$unit})")
                                    ->numeric()->integer()->minValue(0)
                                    ->default(in_array($line->item?->type, ['tools', 'machinery'], true) ? $remaining : 0)
                                    ->required();
                                return $fields;
                            })->all(),
                        [Textarea::make('closure_notes')->label('Catatan Penyelesaian')->rows(2)->maxLength(2000)]
                    ))
                    ->action(function ($record, array $data): void {
                        app(\App\Services\CloseDeliveryOrderOut::class)->handle(
                            $record,
                            $data['dispositions'] ?? [],
                            (int) auth()->id(),
                            $data['closure_notes'] ?? null,
                        );
                    })
                    ->visible(fn ($record): bool => in_array($record->status, ['arrived', 'dispatched', 'partially_returned'], true)
                        && $record->consumableItems()->whereColumn('qty_returned', '<', 'qty_dispatched')->exists()),
                Action::make('print_pdf')
                    ->label('Cetak PDF')
                    ->icon(Heroicon::OutlinedPrinter)
                    ->color('info')
                    ->url(fn ($record) => route('pdf.delivery-order-out', $record))
                    ->openUrlInNewTab(),
            ])
            ->groups([
                Group::make('project.name')
                    ->label('Proyek')
                    ->collapsible()
                    ->getTitleFromRecordUsing(fn ($record): string => $record->project?->name ?? 'Tanpa Proyek'),
            ])
            ->defaultGroup('project.name')
            ->defaultSort('project_sequence', 'asc');
    }

    private static function sourceWarehousesLabel($record, bool $useCode = false): string
    {
        $lines = $record->consumableItems;
        $names = $lines
            ->map(function ($line) use ($useCode) {
                $warehouse = $line->warehouse ?? $record->sourceWarehouse ?? self::warehouseFromMovement($record, $line->item_id);

                return $useCode
                    ? ($warehouse?->code ?? $warehouse?->name)
                    : ($warehouse?->name ?? $warehouse?->code);
            })
            ->filter()
            ->unique()
            ->values();

        if ($names->isNotEmpty()) {
            return $names->implode(', ');
        }

        $warehouse = $record->sourceWarehouse ?? self::warehouseFromMovement($record);

        return $warehouse?->name ?? '-';
    }

    private static function lineWarehouseName($line): string
    {
        $warehouse = $line->warehouse
            ?? $line->deliveryOrderOut?->sourceWarehouse
            ?? ($line->deliveryOrderOut ? self::warehouseFromMovement($line->deliveryOrderOut, $line->item_id) : null);

        return $warehouse?->name ?? '-';
    }

    private static function warehouseFromMovement(DeliveryOrderOut $record, ?int $itemId = null): ?\App\Models\Warehouse
    {
        return InventoryMovement::query()
            ->with('warehouse')
            ->where('reference_type', DeliveryOrderOut::class)
            ->where('reference_id', $record->getKey())
            ->where('movement_type', 'delivery_order_out')
            ->when($itemId, fn ($query) => $query->where('item_id', $itemId))
            ->latest('id')
            ->first()?->warehouse;
    }
}
