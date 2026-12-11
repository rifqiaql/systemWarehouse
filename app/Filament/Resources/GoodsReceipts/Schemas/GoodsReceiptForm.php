<?php

namespace App\Filament\Resources\GoodsReceipts\Schemas;

use App\Models\Item;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class GoodsReceiptForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Informasi Penerimaan')
                ->columns(3)
                ->columnSpanFull()
                ->components([
                    TextInput::make('receipt_number')
                        ->label('Nomor Barang Masuk')
                        ->default(fn () => 'BM-' . date('Ymd') . '-' . strtoupper(substr(uniqid(), -4)))
                        ->helperText('Nomor dibuat otomatis. Bisa disesuaikan dengan nomor dokumen internal.')
                        ->required()
                        ->unique(ignoreRecord: true)
                        ->maxLength(255),
                    Select::make('warehouse_id')
                        ->label('Gudang Penerima')
                        ->placeholder('Pilih gudang tempat barang disimpan')
                        ->relationship('warehouse', 'name')
                        ->searchable()
                        ->preload()
                        ->required(),
                    DatePicker::make('received_at')
                        ->label('Tanggal Diterima')
                        ->default(now())
                        ->required(),
                    TextInput::make('supplier_name')
                        ->label('Pemasok / Sumber Barang')
                        ->placeholder('Contoh: PT Sumber Makmur atau Pembelian Internal')
                        ->maxLength(255),
                    TextInput::make('supplier_reference')
                        ->label('No. Invoice / Surat Pemasok')
                        ->placeholder('Contoh: INV-2026-0142')
                        ->maxLength(255),
                    Textarea::make('notes')
                        ->label('Catatan Penerimaan')
                        ->placeholder('Contoh: Barang diterima lengkap; kemasan satu box sedikit rusak.')
                        ->rows(2)
                        ->columnSpanFull(),
                ]),
            Grid::make(2)->columnSpanFull()->schema([
                Section::make('Material Consumable')
                    ->description('Jumlah diterima ditambahkan ke stok consumable di gudang tujuan.')
                    ->components([
                        Repeater::make('consumable_items')
                            ->label('Daftar Material')
                            ->addActionLabel('Tambah Material')
                            ->columns(2)
                            ->schema([
                                Select::make('item_id')
                                    ->label('Master Item Consumable')
                                    ->placeholder('Cari material, contoh: Masker atau Sarung Tangan')
                                    ->options(fn () => Item::query()->where('type', 'consumable')->orderBy('name')->get()
                                        ->mapWithKeys(fn (Item $item): array => [$item->id => "{$item->item_code} — {$item->name} ({$item->unit})"]))
                                    ->searchable()
                                    ->required(),
                                TextInput::make('qty_received')
                                    ->label('Jumlah Diterima')
                                    ->placeholder('Contoh: 5')
                                    ->numeric()
                                    ->integer()
                                    ->minValue(1)
                                    ->helperText('Gunakan satuan yang tertera pada Master Item.')
                                    ->required(),
                            ])
                            ->defaultItems(0),
                    ]),
                Section::make('Alat & Mesin')
                    ->description('Satu baris untuk satu unit fisik. Setiap unit wajib memiliki Asset Tag sendiri.')
                    ->components([
                        Repeater::make('tool_assets')
                            ->label('Daftar Unit Alat / Mesin')
                            ->addActionLabel('Tambah Satu Unit')
                            ->schema([
                                Select::make('item_id')
                                    ->label('Master Item Alat / Mesin')
                                    ->placeholder('Cari alat, contoh: Gerinda Tangan')
                                    ->options(fn () => Item::query()->where('type', 'tool')->orderBy('name')->get()
                                        ->mapWithKeys(fn (Item $item): array => [$item->id => "{$item->item_code} — {$item->name}"]))
                                    ->searchable()
                                    ->required(),
                                TextInput::make('asset_tag')
                                    ->label('Asset Tag')
                                    ->placeholder('Contoh: AST-WLD-010')
                                    ->required()
                                    ->maxLength(255),
                                TextInput::make('serial_number')
                                    ->label('Nomor Seri')
                                    ->placeholder('Contoh: SN-GRD-2026-006 (boleh kosong jika tidak ada)')
                                    ->maxLength(255),
                                Textarea::make('condition_note')
                                    ->label('Kondisi / Catatan Awal')
                                    ->placeholder('Contoh: Kondisi baik, kelengkapan lengkap.')
                                    ->rows(2),
                            ])
                            ->defaultItems(0),
                    ]),
            ]),
        ]);
    }
}
