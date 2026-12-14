<?php

namespace App\Filament\Resources\DeliveryOrderOuts\Tables;

use Filament\Actions\Action;
use Filament\Actions\ViewAction;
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
                TextColumn::make('project_sequence')
                    ->label('Urutan Proyek')
                    ->formatStateUsing(fn (?int $state): string => $state ? "DO ke-{$state}" : '-')
                    ->sortable(),
                TextColumn::make('sourceWarehouse.name')
                    ->label('Gudang Asal')
                    ->sortable(),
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
                TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'dispatched' => 'warning',
                        'partially_returned' => 'info',
                        'fully_returned' => 'success',
                        'closed' => 'gray',
                        default => 'gray',
                    })
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'dispatched' => 'Terkirim (Di Site)',
                        'partially_returned' => 'Kembali Sebagian',
                        'fully_returned' => 'Kembali Lengkap',
                        'closed' => 'Selesai (Pemakaian Dicatat)',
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
                        'closed' => 'Selesai (Pemakaian Dicatat)',
                    ]),
                SelectFilter::make('source_warehouse_id')
                    ->label('Gudang Asal')
                    ->relationship('sourceWarehouse', 'name'),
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
                                        'dispatched' => 'Terkirim (Di Site)',
                                        'partially_returned' => 'Kembali Sebagian',
                                        'fully_returned' => 'Kembali Lengkap',
                                        'closed' => 'Selesai (Pemakaian Dicatat)',
                                        default => $state ?? '-',
                                    }),
                                TextEntry::make('sourceWarehouse.name')->label('Gudang Asal'),
                                TextEntry::make('project.name')->label('Proyek Tujuan'),
                                TextEntry::make('delivery_location')->label('Lokasi Pengiriman')->placeholder('-')->columnSpanFull(),
                                TextEntry::make('do_date')->label('Tanggal Pengiriman')->date('d M Y'),
                                TextEntry::make('recipient_name')->label('Penerima'),
                                TextEntry::make('dispatcher.name')->label('Petugas Pengirim'),
                                TextEntry::make('closed_at')->label('Tanggal Penyelesaian')->dateTime('d M Y H:i')->placeholder('-'),
                                TextEntry::make('closedBy.name')->label('Diselesaikan Oleh')->placeholder('-'),
                                TextEntry::make('closure_notes')->label('Catatan Penyelesaian')->placeholder('-')->columnSpanFull(),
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
                                        TextEntry::make('qty_consumed')->label('Qty Terpakai'),
                                        TextEntry::make('qty_lost')->label('Qty Hilang'),
                                    ]),
                            ]),
                    ]),
                Action::make('create_return')
                    ->label('Proses Return')
                    ->icon(Heroicon::OutlinedArrowUturnLeft)
                    ->color('warning')
                    ->url(fn ($record) => \App\Filament\Resources\DeliveryOrderReturns\DeliveryOrderReturnResource::getUrl('create') . '?do_out_id=' . $record->id)
                    ->visible(fn ($record) => in_array($record->status, ['dispatched', 'partially_returned'])),
                Action::make('close_do')
                    ->label('Selesaikan DO')
                    ->icon(Heroicon::OutlinedCheckCircle)
                    ->color('success')
                    ->modalHeading('Selesaikan Delivery Order')
                    ->modalDescription('Alokasikan seluruh sisa consumable sebagai terpakai atau hilang. Sisa ini tidak akan ditambahkan kembali ke stok gudang. DO hanya dapat diselesaikan setelah semua alat/mesin sudah dikembalikan atau ditandai hilang melalui DO Return.')
                    ->modalSubmitActionLabel('Selesaikan DO')
                    ->schema(fn ($record): array => array_merge(
                        $record->consumableItems()
                            ->with('item')
                            ->orderBy('id')
                            ->get()
                            ->filter(fn ($line): bool => $line->qty_dispatched > $line->qty_returned)
                            ->flatMap(function ($line): array {
                                $remaining = $line->qty_dispatched - $line->qty_returned;
                                $itemLabel = $line->item?->name ?? 'Material';
                                $unit = $line->item?->unit ?? 'unit';

                                return [
                                    TextInput::make("dispositions.{$line->id}.qty_consumed")
                                        ->label("{$itemLabel} — Terpakai (sisa {$remaining} {$unit})")
                                        ->numeric()->integer()->minValue(0)->default($remaining)->required(),
                                    TextInput::make("dispositions.{$line->id}.qty_lost")
                                        ->label("{$itemLabel} — Hilang")
                                        ->numeric()->integer()->minValue(0)->default(0)->required(),
                                ];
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
                    ->visible(fn ($record): bool => in_array($record->status, ['dispatched', 'partially_returned'], true)
                        && ! $record->toolItems()->where('status', 'on_site')->exists()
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
}
