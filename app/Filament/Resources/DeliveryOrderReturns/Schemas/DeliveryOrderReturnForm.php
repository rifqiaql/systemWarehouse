<?php

namespace App\Filament\Resources\DeliveryOrderReturns\Schemas;

use App\Models\DeliveryOrderOut;
use App\Models\DoOutConsumableItem;
use App\Models\DoReturnConsumableItem;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Illuminate\Database\Eloquent\Builder;

class DeliveryOrderReturnForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Informasi Pengembalian Barang (DO Return)')
                    ->columns(3)
                    ->columnSpanFull()
                    ->components([
                        TextInput::make('return_number')
                            ->label('Nomor DO Return')
                            ->default(fn () => 'DO-RET-' . date('Ymd') . '-' . strtoupper(substr(uniqid(), -4)))
                            ->required()
                            ->unique(ignoreRecord: true)
                            ->maxLength(255),
                        Select::make('do_out_id')
                            ->label('Referensi DO Out (Pengiriman Asal)')
                            ->placeholder('Pilih DO Out aktif...')
                            ->options(fn (): array => self::availableDeliveryOrders())
                            ->getSearchResultsUsing(fn (string $search): array => self::availableDeliveryOrders($search))
                            ->getOptionLabelUsing(function ($value) {
                                $do = DeliveryOrderOut::with('project')->find($value);

                                return $do ? "{$do->do_number} — Proyek: " . ($do->project?->name ?? '-') : (string) $value;
                            })
                            ->default(fn () => request()->query('do_out_id'))
                            ->searchable()
                            ->searchPrompt('Cari nomor DO Out atau nama proyek...')
                            ->required()
                            ->live()
                            ->afterStateUpdated(fn (Set $set) => $set('consumableItems', []))
                            ->disabled(fn ($record) => $record !== null)
                            ->helperText('Daftar berisi DO Out yang masih aktif dan memiliki sisa barang. Jika referensi diganti, pilihan barang return akan dikosongkan.'),
                        DatePicker::make('tanggal_kirim_dari_site')
                            ->label('Tanggal Kirim dari Site ke Workshop')
                            ->default(now())
                            ->required()
                            ->helperText('Tanggal aktual barang diberangkatkan dari site. Tanggal tiba dicatat saat konfirmasi penerimaan di workshop.'),
                        TextInput::make('sender_name')
                            ->label('Nama Pengirim (PIC Site)')
                            ->placeholder('Nama yang menyerahkan barang dari proyek')
                            ->required()
                            ->maxLength(255),
                        Select::make('receiver_user_id')
                            ->label('Petugas Penerima Gudang')
                            ->relationship('receiver', 'name')
                            ->default(fn () => auth()->id())
                            ->required(),
                        Textarea::make('notes')
                            ->label('Catatan Pengembalian')
                            ->rows(2)
                            ->columnSpanFull(),
                    ]),

                Section::make('Barang yang Dikembalikan')
                            ->columnSpanFull()
                            ->description('Pilihan dibatasi ke barang pada DO Out terpilih yang masih memiliki sisa. Buka daftar untuk melihat hingga 50 baris, atau cari dengan kode SP/nama barang.')
                            ->components([
                                Repeater::make('consumableItems')
                                    ->relationship('consumableItems')
                                    ->label('Barang / Material')
                                    ->addActionLabel('Tambah Barang Kembali')
                                    ->itemLabel(fn (array $state): ?string => filled($state['do_out_consumable_item_id'] ?? null)
                                        ? (DoOutConsumableItem::with('item')->find($state['do_out_consumable_item_id'])?->item?->name ?? 'Barang DO') . ' — Qty ' . ($state['qty_returned'] ?? 1)
                                        : 'Barang retur baru')
                                    ->collapsible()
                                    ->columns(4)
                                    ->components([
                                        Select::make('do_out_consumable_item_id')
                                            ->label('Barang dari DO Out')
                                            ->placeholder(fn ($get) => ($get('do_out_id', true) ?? $get('../../do_out_id'))
                                                ? 'Ketik kode SP atau nama barang...'
                                                : 'Pilih Referensi DO Out Terlebih Dahulu')
                                            ->disabled(fn ($get) => ! ($get('do_out_id', true) ?? $get('../../do_out_id')))
                                            ->options(fn (Get $get): array => self::returnableItems(
                                                (int) ($get('do_out_id', true) ?? $get('../../do_out_id') ?? 0),
                                            ))
                                            ->getSearchResultsUsing(fn (string $search, Get $get): array => self::returnableItems(
                                                (int) ($get('do_out_id', true) ?? $get('../../do_out_id') ?? 0),
                                                $search,
                                            ))
                                            ->getOptionLabelUsing(function ($value) {
                                                $outItem = DoOutConsumableItem::with(['item', 'warehouse'])->find($value);
                                                if (! $outItem?->item) {
                                                    return (string) $value;
                                                }

                                                $location = $outItem->storage_location ?: 'Umum';
                                                $remaining = $outItem->qty_dispatched - $outItem->qty_returned;

                                                return "{$outItem->item->item_code} — {$outItem->item->name} (Gudang asal: " . ($outItem->warehouse?->name ?? 'DO lama') . "; {$location}; Sisa: {$remaining} {$outItem->item->unit})";
                                            })
                                            ->searchable()
                                            ->searchPrompt('Cari kode SP atau nama barang dari DO Out ini...')
                                            ->helperText('Barang otomatis kembali ke gudang asal pada baris DO Out yang dipilih.')
                                            ->required()
                                            ->columnSpanFull(),

                                        TextInput::make('qty_returned')
                                            ->label('Qty Kembali')
                                            ->numeric()
                                            ->integer()
                                            ->default(1)
                                            ->minValue(1)
                                            ->required()
                                            ->columnSpan(1),
                                        Select::make('return_condition')
                                            ->label('Kondisi')
                                            ->options(['good' => 'Baik', 'damaged' => 'Rusak'])
                                            ->default('good')
                                            ->required()
                                            ->columnSpan(1),
                                        TextInput::make('storage_location')
                                            ->label('Sublokasi Tujuan')
                                            ->placeholder('Contoh: BOX 1 atau RAK 3')
                                            ->dehydrateStateUsing(fn ($state) => mb_strtoupper(trim((string) $state)))
                                            ->maxLength(255)
                                            ->columnSpan(1),
                                    ])
                                    ->defaultItems(0),
                            ]),
            ]);
    }

    /** @return array<int, string> */
    private static function returnableItems(int $doOutId, ?string $search = null): array
    {
        if ($doOutId < 1) {
            return [];
        }

        $query = self::onlyAvailableLines(DoOutConsumableItem::query()
            ->with(['item', 'warehouse'])
            ->where('do_out_id', $doOutId));

        if (filled($search)) {
            $term = '%' . mb_strtolower(trim($search)) . '%';
            $query->whereHas('item', fn ($itemQuery) => $itemQuery
                ->whereRaw('LOWER(item_code) LIKE ?', [$term])
                ->orWhereRaw('LOWER(name) LIKE ?', [$term]));
        }

        $outItems = $query
            ->orderBy('id')
            ->limit(50)
            ->get();

        if ($outItems->isEmpty()) {
            return [];
        }

        $reservedQuantities = DoReturnConsumableItem::query()
            ->selectRaw('do_out_consumable_item_id, SUM(qty_returned) as reserved_qty')
            ->whereIn('do_out_consumable_item_id', $outItems->pluck('id'))
            ->whereHas('deliveryOrderReturn', fn ($returnQuery) => $returnQuery
                ->where('do_out_id', $doOutId)
                ->where('status', 'in_transit'))
            ->groupBy('do_out_consumable_item_id')
            ->pluck('reserved_qty', 'do_out_consumable_item_id');

        return $outItems
            ->mapWithKeys(function (DoOutConsumableItem $outItem) use ($reservedQuantities): array {
                $code = $outItem->item?->item_code ?? '-';
                $name = $outItem->item?->name ?? 'Item';
                $unit = $outItem->item?->unit ?? 'Unit';
                $remaining = $outItem->qty_dispatched - $outItem->qty_returned - (int) ($reservedQuantities[$outItem->id] ?? 0);
                $location = $outItem->storage_location ?: 'Umum';

                if ($remaining < 1) {
                    return [];
                }

                return [$outItem->id => "{$code} — {$name} (Gudang: " . ($outItem->warehouse?->name ?? 'DO lama') . "; {$location}; Terkirim: {$outItem->qty_dispatched}, Sisa: {$remaining} {$unit})"];
            })
            ->all();
    }

    /** @return array<int, string> */
    private static function availableDeliveryOrders(?string $search = null): array
    {
        $query = DeliveryOrderOut::query()
            ->with('project')
            ->whereIn('status', ['arrived', 'dispatched', 'partially_returned'])
            ->whereHas('consumableItems', fn (Builder $itemQuery) => self::onlyAvailableLines($itemQuery))
            ->orderByDesc('do_date')
            ->orderByDesc('id');

        if (filled($search)) {
            $term = '%' . mb_strtolower(trim($search)) . '%';
            $query->where(function ($doQuery) use ($term): void {
                $doQuery->whereRaw('LOWER(do_number) LIKE ?', [$term])
                    ->orWhereHas('project', fn ($projectQuery) => $projectQuery->whereRaw('LOWER(name) LIKE ?', [$term]));
            });
        }

        return $query
            ->limit(50)
            ->get()
            ->mapWithKeys(fn (DeliveryOrderOut $do): array => [
                $do->id => "{$do->do_number} — Proyek: " . ($do->project?->name ?? '-') . " [Penerima: {$do->recipient_name}]",
            ])
            ->all();
    }

    private static function onlyAvailableLines(Builder $query): Builder
    {
        return $query->whereRaw(
            'do_out_consumable_items.qty_dispatched > do_out_consumable_items.qty_returned + COALESCE((
                SELECT SUM(rci.qty_returned)
                FROM do_return_consumable_items rci
                JOIN delivery_order_returns dor ON dor.id = rci.do_return_id
                WHERE rci.do_out_consumable_item_id = do_out_consumable_items.id AND dor.status = ?
            ), 0)',
            ['in_transit'],
        );
    }
}
