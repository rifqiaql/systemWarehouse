<?php

namespace App\Filament\Resources\Warehouses\RelationManagers;

use App\Services\AdjustConsumableStock;
use App\Models\Item;
use Filament\Actions\Action;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Textarea;
use Filament\Infolists\Components\RepeatableEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class ConsumableStocksRelationManager extends RelationManager
{
    protected static string $relationship = 'consumableStocks';
    protected static ?string $title = 'Rincian Saldo';

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('item_id')
                    ->label('Master Item')
                    ->placeholder('Pilih barang atau cari kode SP/nama...')
                    ->options(fn (): array => self::searchItems(null, (int) $this->getOwnerRecord()->getKey()))
                    ->getSearchResultsUsing(fn (string $search): array => self::searchItems($search, (int) $this->getOwnerRecord()->getKey()))
                    ->getOptionLabelUsing(fn ($value): ?string => self::itemLabel($value))
                    ->searchable()
                    ->searchPrompt('Cari kode SP atau nama barang...')
                    ->required()
                    ->disabled(fn ($record) => $record !== null),
                TextInput::make('quantity')
                    ->label('Jumlah Stok')
                    ->numeric()
                    ->required()
                    ->default(0)
                    ->minValue(0),
                TextInput::make('storage_location')->label('Sublokasi')->placeholder('Contoh: BOX 1 / RAK 3')->dehydrateStateUsing(fn ($state) => mb_strtoupper(trim((string) $state))),
                Select::make('condition')->label('Kondisi')->options(['good' => 'Baik', 'damaged' => 'Rusak'])->default('good')->required(),
            ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (\Illuminate\Database\Eloquent\Builder $query) => $query->where('quantity', '>', 0))
            ->columns([
                TextColumn::make('row_index')->label('No.')->rowIndex(),
                TextColumn::make('item.type')
                    ->label('Kategori')
                    ->badge()
                    ->formatStateUsing(fn (?string $state): string => match ($state) {
                        'machinery' => 'Machinery',
                        'tools' => 'Tools',
                        'consumable' => 'Consumable',
                        'sparepart' => 'Sparepart',
                        default => $state ?? '-',
                    }),
                TextColumn::make('item.item_code')
                    ->label('Kode Item')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('item.name')
                    ->label('Nama Barang')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('item.unit')
                    ->label('Satuan'),
                TextColumn::make('quantity')
                    ->label('Stok')
                    ->sortable()
                    ->badge()
                    ->color(fn ($record) => $record->quantity <= ($record->item?->minimum_stock ?? 0) ? 'danger' : 'success'),
                TextColumn::make('storage_location')->label('Sublokasi')->placeholder('Umum')->toggleable(),
                TextColumn::make('condition')->label('Kondisi')->badge()->formatStateUsing(fn (?string $state) => $state === 'damaged' ? 'Rusak' : 'Baik')->color(fn (?string $state) => $state === 'damaged' ? 'danger' : 'success'),
                TextColumn::make('item.minimum_stock')
                    ->label('Stok Minimum'),
                TextColumn::make('updated_at')
                    ->label('Terakhir Update')
                    ->dateTime('d M Y H:i')
                    ->sortable(),
            ])
            ->headerActions([
                Action::make('adjustWarehouseStock')
                    ->label('Penyesuaian Stok')
                    ->schema([
                        Select::make('item_id')
                            ->label('Master Item')
                            ->placeholder('Pilih barang atau cari kode SP/nama...')
                            ->options(fn (): array => self::searchItems(null, (int) $this->getOwnerRecord()->getKey()))
                            ->getSearchResultsUsing(fn (string $search): array => self::searchItems($search, (int) $this->getOwnerRecord()->getKey()))
                            ->getOptionLabelUsing(fn ($value): ?string => self::itemLabel($value))
                            ->searchable()
                            ->searchPrompt('Cari kode SP atau nama barang...')
                            ->required(),
                        TextInput::make('storage_location')->label('Sublokasi')->placeholder('Kosongkan untuk lokasi umum.')->dehydrateStateUsing(fn ($state) => mb_strtoupper(trim((string) $state))),
                        Select::make('condition')->label('Kondisi Stok')->options(['good' => 'Baik', 'damaged' => 'Rusak'])->default('good')->required(),
                        TextInput::make('quantity_change')
                            ->label('Perubahan Jumlah')
                            ->numeric()
                            ->integer()
                            ->rule('not_in:0')
                            ->required()
                            ->helperText('Angka positif menambah stok; angka negatif mengurangi stok.'),
                        Textarea::make('reason')
                            ->label('Alasan Penyesuaian')
                            ->required()
                            ->maxLength(2000)
                            ->placeholder('Contoh: Koreksi hasil stock opname.'),
                    ])
                    ->action(function (array $data): void {
                        app(AdjustConsumableStock::class)->handle(
                            (int) $this->getOwnerRecord()->getKey(),
                            (int) $data['item_id'],
                            (int) auth()->id(),
                            $data,
                        );
                    }),
            ])
            ->recordActions([
                Action::make('markDamaged')
                    ->label('Catat Rusak')
                    ->color('danger')
                    ->visible(fn ($record) => $record->condition === 'good' && $record->quantity > 0)
                    ->schema([
                        TextInput::make('quantity')->label('Jumlah Rusak')->numeric()->integer()->minValue(1)->maxValue(fn ($record) => $record->quantity)->required(),
                        Textarea::make('reason')->label('Catatan Pemeriksaan')->required()->maxLength(2000)->placeholder('Jelaskan kerusakan yang ditemukan.'),
                    ])
                    ->action(fn ($record, array $data) => app(AdjustConsumableStock::class)->reclassify(
                        (int) $record->warehouse_id, (int) $record->item_id, (int) auth()->id(),
                        (string) $record->storage_location, 'good', 'damaged', (int) $data['quantity'], (string) $data['reason'],
                    )),
                Action::make('markGood')
                    ->label('Tandai Baik')
                    ->color('success')
                    ->visible(fn ($record) => $record->condition === 'damaged' && $record->quantity > 0)
                    ->schema([
                        TextInput::make('quantity')->label('Jumlah Sudah Baik')->numeric()->integer()->minValue(1)->maxValue(fn ($record) => $record->quantity)->required(),
                        Textarea::make('reason')->label('Catatan Pemeriksaan')->required()->maxLength(2000)->placeholder('Jelaskan hasil pemeriksaan/perbaikan.'),
                    ])
                    ->action(fn ($record, array $data) => app(AdjustConsumableStock::class)->reclassify(
                        (int) $record->warehouse_id, (int) $record->item_id, (int) auth()->id(),
                        (string) $record->storage_location, 'damaged', 'good', (int) $data['quantity'], (string) $data['reason'],
                    )),
                Action::make('adjustStock')
                    ->label('Penyesuaian Stok')
                    ->schema([
                        TextInput::make('storage_location')->label('Sublokasi')->default(fn ($record) => $record?->storage_location ?? '')->dehydrateStateUsing(fn ($state) => mb_strtoupper(trim((string) $state))),
                        Select::make('condition')->label('Kondisi Stok')->options(['good' => 'Baik', 'damaged' => 'Rusak'])->default(fn ($record) => $record?->condition ?? 'good')->required(),
                        TextInput::make('quantity_change')
                            ->label('Perubahan Jumlah')
                            ->numeric()
                            ->integer()
                            ->rule('not_in:0')
                            ->required()
                            ->helperText('Gunakan angka positif untuk menambah dan negatif untuk mengurangi.'),
                        Textarea::make('reason')
                            ->label('Alasan Penyesuaian')
                            ->required()
                            ->maxLength(2000)
                            ->placeholder('Contoh: Koreksi hasil stock opname 14 Des 2026.'),
                    ])
                    ->action(function ($record, array $data): void {
                        app(AdjustConsumableStock::class)->handle(
                            (int) $record->warehouse_id,
                            (int) $record->item_id,
                            (int) auth()->id(),
                            $data,
                        );
                    }),
                ViewAction::make()
                    ->label('Riwayat Penyesuaian')
                    ->infolist([
                        RepeatableEntry::make('adjustments')
                            ->columns(4)
                            ->placeholder('Belum ada penyesuaian manual.')
                            ->schema([
                                TextEntry::make('created_at')->label('Waktu')->dateTime('d M Y H:i'),
                                TextEntry::make('user.name')->label('Petugas'),
                                TextEntry::make('quantity_change')->label('Perubahan')->badge(),
                                TextEntry::make('reason')->label('Alasan')->columnSpanFull(),
                                TextEntry::make('quantity_before')->label('Sebelum'),
                                TextEntry::make('quantity_after')->label('Sesudah'),
                            ]),
                        RepeatableEntry::make('movements')
                            ->label('Riwayat Pergerakan Stok')
                            ->columns(4)
                            ->placeholder('Belum ada pergerakan stok yang tercatat.')
                            ->schema([
                                TextEntry::make('created_at')->label('Waktu')->dateTime('d M Y H:i'),
                                TextEntry::make('movement_type')->label('Jenis Pergerakan'),
                                TextEntry::make('quantity_change')->label('Perubahan')->badge(),
                                TextEntry::make('quantity_after')->label('Saldo Sesudah'),
                                TextEntry::make('user.name')->label('Petugas')->placeholder('Sistem / Import'),
                                TextEntry::make('notes')->label('Catatan')->placeholder('-')->columnSpanFull(),
                            ]),
                    ]),
            ])
            ->defaultSort('item_id')
            ->defaultPaginationPageOption(10)
            ->paginationPageOptions([10, 25, 50]);

    }

    private static function searchItems(?string $search = null, ?int $warehouseId = null): array
    {
        $query = Item::query()
            ->whereHas('consumableStocks', fn ($stockQuery) => $stockQuery->where('warehouse_id', $warehouseId))
            ->withSum(['consumableStocks as warehouse_quantity' => fn ($stockQuery) => $stockQuery->where('warehouse_id', $warehouseId)], 'quantity')
            ->orderBy('item_code');

        if (filled($search)) {
            $term = '%' . mb_strtolower(trim($search)) . '%';
            $query->where(fn ($itemQuery) => $itemQuery
                ->whereRaw('LOWER(item_code) LIKE ?', [$term])
                ->orWhereRaw('LOWER(name) LIKE ?', [$term]));
        }

        return $query->limit(50)->get()
            ->mapWithKeys(fn (Item $item): array => [$item->id => "{$item->item_code} — {$item->name} (Saldo gudang: {$item->warehouse_quantity} {$item->unit})"])
            ->all();
    }

    private static function itemLabel(mixed $value): ?string
    {
        if (blank($value)) {
            return null;
        }

        $item = Item::query()->find($value);

        return $item ? "{$item->item_code} — {$item->name} ({$item->unit})" : null;
    }
}
