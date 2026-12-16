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
            Grid::make(1)->columnSpanFull()->schema([
                Section::make('Barang Masuk (Semua Kategori)')
                    ->description('Tools, Machinery, Consumable, dan Sparepart dicatat sebagai saldo kuantitas per gudang dan sublokasi.')
                    ->components([
                        Repeater::make('items')
                            ->label('Daftar Barang')
                            ->addActionLabel('Tambah Barang')
                            ->itemLabel(fn (array $state): ?string => filled($state['item_id'] ?? null)
                                ? (Item::find($state['item_id'])?->name ?? 'Barang terpilih') . ' — Qty ' . ($state['qty_received'] ?? 1)
                                : 'Barang baru')
                            ->collapsible()
                            ->columns(3)
                            ->schema([
                                Select::make('item_id')
                                    ->label('Master Item')
                                    ->placeholder('Pilih barang atau cari kode SP/nama...')
                                    ->options(fn (): array => self::items())
                                    ->getSearchResultsUsing(fn (string $search): array => self::items($search))
                                    ->getOptionLabelUsing(function ($value): ?string {
                                        if (blank($value)) {
                                            return null;
                                        }

                                        $item = Item::query()->find($value);

                                        return $item ? "{$item->item_code} — {$item->name} ({$item->unit})" : null;
                                    })
                                    ->searchable()
                                    ->searchPrompt('Cari kode SP atau nama barang...')
                                    ->required()
                                    ->columnSpanFull(),
                                TextInput::make('storage_location')
                                    ->label('Sublokasi')
                                    ->placeholder('Contoh: BOX 1, RAK 3, LANTAI 2')
                                    ->dehydrateStateUsing(fn ($state) => mb_strtoupper(trim((string) $state)))
                                    ->helperText('Isi posisi di dalam gudang; kosongkan jika tidak ada sublokasi.')
                                    ->maxLength(255),
                                Select::make('condition')
                                    ->label('Kondisi Diterima')
                                    ->options(['good' => 'Baik', 'damaged' => 'Rusak'])
                                    ->default('good')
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
            ]),
        ]);
    }

    /** @return array<int, string> */
    private static function items(?string $search = null): array
    {
        $query = Item::query()->orderBy('item_code');

        if (filled($search)) {
            $term = '%' . mb_strtolower(trim($search)) . '%';
            $query->where(fn ($itemQuery) => $itemQuery
                ->whereRaw('LOWER(item_code) LIKE ?', [$term])
                ->orWhereRaw('LOWER(name) LIKE ?', [$term]));
        }

        return $query
            ->limit(50)
            ->get()
            ->mapWithKeys(fn (Item $item): array => [$item->id => "{$item->item_code} — {$item->name} ({$item->unit})"])
            ->all();
    }
}
