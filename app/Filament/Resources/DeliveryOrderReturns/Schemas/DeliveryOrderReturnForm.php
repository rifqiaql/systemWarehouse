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
                            ->options(function ($state) {
                                $selectedId = $state ?? request()->query('do_out_id');

                                return DeliveryOrderOut::with(['project', 'sourceWarehouse'])
                                    ->where(function ($query) use ($selectedId) {
                                        $query->whereIn('status', ['dispatched', 'partially_returned']);
                                        if ($selectedId) {
                                            $query->orWhere('id', $selectedId);
                                        }
                                    })
                                    ->get()
                                    ->mapWithKeys(function ($do) {
                                        $label = "{$do->do_number} — Proyek: " . ($do->project?->name ?? '-') . " [Penerima: {$do->recipient_name}]";

                                        return [$do->id => $label];
                                    });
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

                Section::make('Sisa Material yang Dikembalikan')
                            ->description('Material sisa proyek yang dikembalikan ke stok gudang')
                            ->components([
                                Repeater::make('consumableItems')
                                    ->relationship('consumableItems')
                                    ->label('Barang / Material')
                                    ->addActionLabel('Tambah Barang Kembali')
                                    ->columns(4)
                                    ->components([
                                        Select::make('do_out_consumable_item_id')
                                            ->label('Pilih Detail Barang dari DO Out')
                                            ->placeholder(fn ($get) => ($get('do_out_id', true) ?? $get('../../do_out_id'))
                                                ? 'Pilih material...'
                                                : 'Pilih Referensi DO Out Terlebih Dahulu')
                                            ->disabled(fn ($get) => ! ($get('do_out_id', true) ?? $get('../../do_out_id')))
                                            ->options(function ($get, $state) {
                                                $doOutId = $get('do_out_id', true) ?? $get('../../do_out_id');
                                                if (! $doOutId) {
                                                    return [];
                                                }

                                                return DoOutConsumableItem::with('item')
                                                    ->where('do_out_id', $doOutId)
                                                    ->where(function ($query) use ($state) {
                                                        $query->whereColumn('qty_returned', '<', 'qty_dispatched');
                                                        if ($state) $query->orWhereKey($state);
                                                    })
                                                    ->get()
                                                    ->mapWithKeys(function ($outItem) {
                                                        $name = $outItem->item?->name ?? 'Item';
                                                        $unit = $outItem->item?->unit ?? 'Unit';
                                                        $sisaBisaKembali = $outItem->qty_dispatched - $outItem->qty_returned;

                                                        return [$outItem->id => "{$name} (Terkirim: {$outItem->qty_dispatched}, Sisa: {$sisaBisaKembali} {$unit})"];
                                                    });
                                            })
                                            ->getOptionLabelUsing(function ($value) {
                                                $item = DoOutConsumableItem::with('item')->find($value)?->item;
                                                return $item ? "{$item->item_code} - {$item->name} ({$item->unit})" : (string) $value;
                                            })
                                            ->searchable()
                                            ->required()
                                            ->columnSpan(1),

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
