<?php

namespace App\Filament\Resources\Warehouses\RelationManagers;

use App\Models\Item;
use App\Models\ConsumableStock;
use App\Services\AdjustConsumableStock;
use Filament\Actions\Action;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\HtmlString;

class StockSummaryRelationManager extends RelationManager
{
    protected static string $relationship = 'consumableStocks';
    protected static ?string $title = 'Saldo Stok';

    public function table(Table $table): Table
    {
        $warehouseId = (int) $this->getOwnerRecord()->getKey();

        $stockTotal = fn (string $condition) => DB::table('consumable_stocks')
            ->selectRaw('COALESCE(SUM(quantity), 0)')
            ->whereColumn('item_id', 'items.id')
            ->where('warehouse_id', $warehouseId)
            ->where('condition', $condition);

        return $table
            ->query(Item::query()
                ->whereHas('consumableStocks', fn (Builder $query) => $query->where('warehouse_id', $warehouseId)->where('quantity', '>', 0))
                ->addSelect([
                    'good_quantity' => $stockTotal('good'),
                    'damaged_quantity' => $stockTotal('damaged'),
                    'location_count' => DB::table('consumable_stocks')->selectRaw('COUNT(DISTINCT storage_location)')
                        ->whereColumn('item_id', 'items.id')->where('warehouse_id', $warehouseId)->where('quantity', '>', 0),
                ])
                ->orderBy('item_code'))
            ->heading('Ringkasan Stok Barang')
            ->description('Satu baris per item. Buka Detail untuk memeriksa saldo dan mencatat perubahan kondisi.')
            ->headerActions([
                Action::make('adjustWarehouseStock')
                    ->label('Penyesuaian Stok')
                    ->modalHeading('Penyesuaian Stok Gudang')
                    ->modalSubmitActionLabel('Simpan Penyesuaian')
                    ->visible(fn (): bool => Gate::allows('update', $this->getOwnerRecord()))
                    ->schema([
                        Select::make('item_id')
                            ->label('Master Item')
                            ->placeholder('Pilih barang atau cari kode SP/nama...')
                            ->options(fn (): array => self::searchItems())
                            ->getSearchResultsUsing(fn (string $search): array => self::searchItems($search))
                            ->getOptionLabelUsing(fn ($value): ?string => self::itemLabel($value))
                            ->searchable()
                            ->searchPrompt('Cari kode SP atau nama barang...')
                            ->required(),
                        TextInput::make('storage_location')
                            ->label('Sublokasi')
                            ->placeholder('Kosongkan untuk lokasi umum; contoh RAK 2')
                            ->dehydrateStateUsing(fn ($state): string => mb_strtoupper(trim((string) $state)))
                            ->maxLength(255),
                        Select::make('condition')
                            ->label('Kondisi Stok')
                            ->options(['good' => 'Baik', 'damaged' => 'Rusak'])
                            ->default('good')
                            ->required(),
                        TextInput::make('quantity_change')
                            ->label('Perubahan Jumlah')
                            ->numeric()
                            ->integer()
                            ->rules(['not_in:0'])
                            ->required()
                            ->helperText('Positif menambah stok; negatif mengurangi stok. Tidak boleh melebihi saldo yang tersedia.'),
                        Textarea::make('reason')
                            ->label('Alasan Penyesuaian')
                            ->placeholder('Contoh: Koreksi hasil stock opname.')
                            ->rows(3)
                            ->maxLength(2000)
                            ->required()
                            ->columnSpanFull(),
                    ])
                    ->action(function (array $data) use ($warehouseId): void {
                        app(AdjustConsumableStock::class)->handle(
                            $warehouseId,
                            (int) $data['item_id'],
                            (int) auth()->id(),
                            $data,
                        );
                    }),
            ])
            ->columns([
                TextColumn::make('row_index')->label('No.')->rowIndex(),
                TextColumn::make('item_code')->label('Kode Item')->searchable()->sortable()->weight('bold'),
                TextColumn::make('name')->label('Nama Barang')->searchable()->sortable()->wrap(),
                TextColumn::make('type')->label('Kategori')->badge()->formatStateUsing(fn (?string $state) => match ($state) {
                    'tools' => 'Tools', 'machinery' => 'Machinery', 'consumable' => 'Consumable', 'sparepart' => 'Sparepart', default => $state ?? '-',
                }),
                TextColumn::make('good_quantity')->label('Baik')->numeric()->badge()->color('success'),
                TextColumn::make('damaged_quantity')->label('Rusak')->numeric()->badge()->color(fn ($state) => (int) $state > 0 ? 'danger' : 'gray'),
                TextColumn::make('total_quantity')->label('Total')->numeric()->getStateUsing(fn (Item $record): int => (int) $record->good_quantity + (int) $record->damaged_quantity),
                TextColumn::make('unit')->label('Satuan'),
                TextColumn::make('location_count')->label('Sublokasi')->numeric(),
                TextColumn::make('minimum_stock')->label('Min. Stok')->numeric(),
            ])
            ->filters([
                SelectFilter::make('type')->label('Kategori')->options([
                    'tools' => 'Tools', 'machinery' => 'Machinery', 'consumable' => 'Consumable', 'sparepart' => 'Sparepart',
                ]),
            ])
            ->recordActions([
                Action::make('adjustItemStock')
                    ->label('Ubah Saldo')
                    ->modalHeading(fn (Item $record): string => "Penyesuaian Stok — {$record->item_code}")
                    ->modalDescription('Pilih saldo spesifik berdasarkan sublokasi dan kondisi. Angka negatif mengurangi stok, angka positif menambah stok.')
                    ->modalSubmitActionLabel('Simpan Penyesuaian')
                    ->modalWidth('2xl')
                    ->visible(fn (): bool => Gate::allows('update', $this->getOwnerRecord()))
                    ->schema(fn (Item $record): array => [
                        Select::make('stock_id')
                            ->label('Saldo yang disesuaikan')
                            ->options(fn () => $record->consumableStocks()
                                ->where('warehouse_id', $warehouseId)
                                ->where('quantity', '>', 0)
                                ->orderBy('storage_location')
                                ->orderBy('condition')
                                ->get()
                                ->mapWithKeys(fn (ConsumableStock $stock): array => [
                                    $stock->id => ($stock->storage_location ?: 'Umum') . ' — '
                                        . ($stock->condition === 'damaged' ? 'Rusak' : 'Baik')
                                        . " ({$stock->quantity} {$record->unit})",
                                ])
                                ->all())
                            ->required(),
                        TextInput::make('quantity_change')
                            ->label('Perubahan Jumlah')
                            ->numeric()
                            ->integer()
                            ->rules(['not_in:0'])
                            ->required()
                            ->helperText('Contoh: -3 mengurangi 3 unit; 2 menambah 2 unit. Stok tidak boleh menjadi negatif.'),
                        Textarea::make('reason')
                            ->label('Alasan Penyesuaian')
                            ->placeholder('Contoh: Koreksi hasil stock opname.')
                            ->rows(3)
                            ->maxLength(2000)
                            ->required()
                            ->columnSpanFull(),
                    ])
                    ->action(function (Item $record, array $data) use ($warehouseId): void {
                        $stock = ConsumableStock::query()
                            ->whereKey($data['stock_id'])
                            ->where('item_id', $record->id)
                            ->where('warehouse_id', $warehouseId)
                            ->firstOrFail();

                        app(AdjustConsumableStock::class)->handle(
                            $warehouseId,
                            $record->id,
                            (int) auth()->id(),
                            [
                                'storage_location' => $stock->storage_location,
                                'condition' => $stock->condition,
                                'quantity_change' => $data['quantity_change'],
                                'reason' => $data['reason'],
                            ],
                        );
                    }),
                Action::make('stock_details')
                    ->label('Detail')
                    ->modalHeading(fn (Item $record) => "Detail Stok — {$record->item_code}")
                    ->modalSubmitActionLabel('Simpan Perubahan')
                    ->modalWidth('3xl')
                    ->schema(function (Item $record) use ($warehouseId): array {
                        $rows = $record->consumableStocks()->where('warehouse_id', $warehouseId)
                            ->where('quantity', '>', 0)->orderBy('storage_location')->orderBy('condition')->get();
                        $stocksById = $rows->keyBy('id');
                        $html = '<div class="was-stock-breakdown">'
                            . '<strong class="was-stock-breakdown-title">Ringkasan saldo</strong>'
                            . '<div class="was-stock-breakdown-total">Baik: ' . (int) $record->good_quantity
                            . ' · Rusak: ' . (int) $record->damaged_quantity
                            . ' · Total: ' . ((int) $record->good_quantity + (int) $record->damaged_quantity)
                            . ' ' . e($record->unit) . '</div>'
                            . '<div class="was-stock-breakdown-help">Pilih saldo di bawah untuk melihat lokasi/kondisi spesifik.</div>'
                            . '</div>';

                        return [
                            Placeholder::make('stock_breakdown')->label('')->content(new HtmlString($html))->columnSpanFull(),
                            Select::make('stock_id')->label('Pilih saldo yang diperiksa')->options($rows->mapWithKeys(fn (ConsumableStock $stock) => [
                                $stock->id => ($stock->storage_location ?: 'Umum') . ' — ' . ($stock->condition === 'damaged' ? 'Rusak' : 'Baik') . ' (' . $stock->quantity . ' ' . $record->unit . ')',
                            ]))->placeholder('Pilih lokasi dan kondisi stok...')->required()->live(),
                            Select::make('new_condition')->label('Ubah kondisi menjadi')->options(['damaged' => 'Rusak', 'good' => 'Baik'])->placeholder('Pilih kondisi...')->required(),
                            TextInput::make('quantity')->label('Jumlah yang diubah')->numeric()->integer()->minValue(1)
                                ->maxValue(fn (Get $get) => $stocksById->get($get('stock_id'))?->quantity ?? 1)
                                ->rules([function (Get $get) use ($record, $warehouseId): \Closure {
                                    return function (string $attribute, mixed $value, \Closure $fail) use ($get, $record, $warehouseId): void {
                                        $stock = ConsumableStock::query()->whereKey($get('stock_id'))
                                            ->where('item_id', $record->id)->where('warehouse_id', $warehouseId)->first();
                                        if (! $stock || (int) $value < 1 || (int) $value > $stock->quantity) {
                                            $fail('Jumlah harus antara 1 dan saldo tersedia pada sublokasi dan kondisi terpilih.');
                                        }
                                    };
                                }])
                                ->helperText(fn (Get $get) => ($stock = $stocksById->get($get('stock_id')))
                                    ? "Maksimal {$stock->quantity} {$record->unit} pada saldo terpilih."
                                    : 'Pilih saldo untuk melihat jumlah maksimal.')
                                ->required(),
                            Textarea::make('reason')->label('Catatan pemeriksaan / perbaikan')->placeholder('Contoh: Unit selesai diperbaiki dan lulus pengecekan fungsi.')->rows(2)->required()->maxLength(2000)->columnSpanFull(),
                        ];
                    })
                    ->action(function (Item $record, array $data) use ($warehouseId): void {
                        $stock = ConsumableStock::query()->whereKey($data['stock_id'])->where('item_id', $record->id)->where('warehouse_id', $warehouseId)->firstOrFail();
                        $target = $data['new_condition'];
                        $quantity = (int) ($data['quantity'] ?? 0);
                        if ($quantity < 1 || $quantity > $stock->quantity) {
                            throw \Illuminate\Validation\ValidationException::withMessages([
                                'quantity' => "Jumlah harus antara 1 dan {$stock->quantity} {$record->unit}.",
                            ]);
                        }
                        if ($stock->condition === $target) {
                            \Illuminate\Support\Facades\Validator::make([], [])->after(fn ($validator) => $validator->errors()->add('new_condition', 'Pilih kondisi yang berbeda dari kondisi saat ini.'))->validate();
                        }
                        app(AdjustConsumableStock::class)->reclassify($warehouseId, $record->id, (int) auth()->id(), $stock->storage_location, $stock->condition, $target, $quantity, (string) $data['reason']);
                    }),
            ])
            ->recordAction('stock_details')
            ->defaultSort('item_code')
            ->paginated([10, 25, 50])
            ->defaultPaginationPageOption(25);
    }

    /** @return array<int, string> */
    private static function searchItems(?string $search = null): array
    {
        $query = Item::query()->orderBy('item_code');

        if (filled($search)) {
            $term = '%' . mb_strtolower(trim($search)) . '%';
            $query->where(fn (Builder $itemQuery) => $itemQuery
                ->whereRaw('LOWER(item_code) LIKE ?', [$term])
                ->orWhereRaw('LOWER(name) LIKE ?', [$term]));
        }

        return $query->limit(50)->get()
            ->mapWithKeys(fn (Item $item): array => [$item->id => "{$item->item_code} — {$item->name} ({$item->unit})"])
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
