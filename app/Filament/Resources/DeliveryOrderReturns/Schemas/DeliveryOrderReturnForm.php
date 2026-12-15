<?php

namespace App\Filament\Resources\DeliveryOrderReturns\Schemas;

use App\Models\DeliveryOrderOut;
use App\Models\DoOutConsumableItem;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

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
                            ->getSearchResultsUsing(function (string $search): array {
                                $term = '%' . mb_strtolower(trim($search)) . '%';

                                return DeliveryOrderOut::with(['project', 'sourceWarehouse'])
                                    ->whereIn('status', ['dispatched', 'partially_returned'])
                                    ->where(function ($query) use ($term): void {
                                        $query->whereRaw('LOWER(do_number) LIKE ?', [$term])
                                            ->orWhereHas('project', fn ($projectQuery) => $projectQuery->whereRaw('LOWER(name) LIKE ?', [$term]));
                                    })
                                    ->orderByDesc('do_date')
                                    ->limit(50)
                                    ->get()
                                    ->mapWithKeys(function ($do) {
                                        $label = "{$do->do_number} — Proyek: " . ($do->project?->name ?? '-') . " [Penerima: {$do->recipient_name}]";

                                        return [$do->id => $label];
                                    })
                                    ->all();
                            })
                            ->getOptionLabelUsing(function ($value) {
                                $do = DeliveryOrderOut::with('project')->find($value);

                                return $do ? "{$do->do_number} — Proyek: " . ($do->project?->name ?? '-') : (string) $value;
                            })
                            ->default(fn () => request()->query('do_out_id'))
                            ->searchable()
                            ->required()
                            ->live()
                            ->disabled(fn ($record) => $record !== null)
                            ->helperText('Hanya menampilkan DO Out yang belum selesai/kembali lengkap'),
                        Select::make('destination_warehouse_id')
                            ->label('Gudang Tujuan Penerimaan')
                            ->relationship('destinationWarehouse', 'name')
                            ->searchable()
                            ->preload()
                            ->required(),
                        DatePicker::make('return_date')
                            ->label('Tanggal Pengembalian')
                            ->default(now())
                            ->required(),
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
                            ->description('Pilih barang dari DO Out, lalu catat jumlah dan kondisinya.')
                            ->components([
                                Repeater::make('consumableItems')
                                    ->relationship('consumableItems')
                                    ->label('Barang / Material')
                                    ->addActionLabel('Tambah Barang Kembali')
                                    ->columns(4)
                                    ->components([
                                        Select::make('do_out_consumable_item_id')
                                            ->label('Barang dari DO Out')
                                            ->placeholder(fn ($get) => ($get('do_out_id', true) ?? $get('../../do_out_id'))
                                                ? 'Ketik kode SP atau nama barang...'
                                                : 'Pilih Referensi DO Out Terlebih Dahulu')
                                            ->disabled(fn ($get) => ! ($get('do_out_id', true) ?? $get('../../do_out_id')))
                                            ->getSearchResultsUsing(function (string $search, $get): array {
                                                $doOutId = $get('do_out_id', true) ?? $get('../../do_out_id');
                                                if (! $doOutId) {
                                                    return [];
                                                }

                                                $term = '%' . mb_strtolower(trim($search)) . '%';

                                                return DoOutConsumableItem::with('item')
                                                    ->where('do_out_id', $doOutId)
                                                    ->whereColumn('qty_returned', '<', 'qty_dispatched')
                                                    ->whereHas('item', function ($query) use ($term): void {
                                                        $query->whereRaw('LOWER(item_code) LIKE ?', [$term])
                                                            ->orWhereRaw('LOWER(name) LIKE ?', [$term]);
                                                    })
                                                    ->orderBy('id')
                                                    ->limit(50)
                                                    ->get()
                                                    ->mapWithKeys(function ($outItem): array {
                                                        $code = $outItem->item?->item_code ?? '-';
                                                        $name = $outItem->item?->name ?? 'Item';
                                                        $unit = $outItem->item?->unit ?? 'Unit';
                                                        $sisaBisaKembali = $outItem->qty_dispatched - $outItem->qty_returned;

                                                        $location = $outItem->storage_location ?: 'Umum';

                                                        return [$outItem->id => "{$code} — {$name} (Asal: {$location}; Terkirim: {$outItem->qty_dispatched}, Sisa: {$sisaBisaKembali} {$unit})"];
                                                    })
                                                    ->all();
                                            })
                                            ->getOptionLabelUsing(function ($value) {
                                                $outItem = DoOutConsumableItem::with('item')->find($value);
                                                if (! $outItem?->item) {
                                                    return (string) $value;
                                                }

                                                $location = $outItem->storage_location ?: 'Umum';
                                                $remaining = $outItem->qty_dispatched - $outItem->qty_returned;

                                                return "{$outItem->item->item_code} — {$outItem->item->name} (Asal: {$location}; Sisa: {$remaining} {$outItem->item->unit})";
                                            })
                                            ->searchable()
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
}
