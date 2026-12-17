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
use Illuminate\Support\HtmlString;

class StockSummaryRelationManager extends RelationManager
{
    protected static string $relationship = 'consumableStocks';
    protected static ?string $title = 'Ringkasan Stok';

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
                Action::make('stock_details')
                    ->label('Detail')
                    ->modalHeading(fn (Item $record) => "Detail Stok — {$record->item_code}")
                    ->modalSubmitActionLabel('Simpan Perubahan')
                    ->modalWidth('3xl')
                    ->schema(function (Item $record) use ($warehouseId): array {
                        $rows = $record->consumableStocks()->where('warehouse_id', $warehouseId)
                            ->where('quantity', '>', 0)->orderBy('storage_location')->orderBy('condition')->get();
                        $html = '<div style="padding:12px 16px;border:1px solid #e5e7eb;border-radius:10px;background:#f8f7f5"><strong>Ringkasan saldo</strong><div style="margin-top:6px">Baik: ' . (int) $record->good_quantity . ' · Rusak: ' . (int) $record->damaged_quantity . ' · Total: ' . ((int) $record->good_quantity + (int) $record->damaged_quantity) . ' ' . e($record->unit) . '</div><div style="margin-top:4px;color:#6b7280;font-size:0.875rem">Pilih saldo di bawah untuk melihat lokasi/kondisi spesifik.</div></div>';

                        return [
                            Placeholder::make('stock_breakdown')->label('')->content(new HtmlString($html))->columnSpanFull(),
                            Select::make('stock_id')->label('Pilih saldo yang diperiksa')->options($rows->mapWithKeys(fn (ConsumableStock $stock) => [
                                $stock->id => ($stock->storage_location ?: 'Umum') . ' — ' . ($stock->condition === 'damaged' ? 'Rusak' : 'Baik') . ' (' . $stock->quantity . ' ' . $record->unit . ')',
                            ]))->placeholder('Pilih lokasi dan kondisi stok...')->required()->live(),
                            Select::make('new_condition')->label('Ubah kondisi menjadi')->options(['damaged' => 'Rusak', 'good' => 'Baik'])->placeholder('Pilih kondisi...')->required(),
                            TextInput::make('quantity')->label('Jumlah yang diubah')->numeric()->integer()->minValue(1)
                                ->maxValue(fn (Get $get) => ConsumableStock::find($get('stock_id'))?->quantity ?? 1)
                                ->rules([function (Get $get) use ($record, $warehouseId): \Closure {
                                    return function (string $attribute, mixed $value, \Closure $fail) use ($get, $record, $warehouseId): void {
                                        $stock = ConsumableStock::query()->whereKey($get('stock_id'))
                                            ->where('item_id', $record->id)->where('warehouse_id', $warehouseId)->first();
                                        if (! $stock || (int) $value < 1 || (int) $value > $stock->quantity) {
                                            $fail('Jumlah harus antara 1 dan saldo tersedia pada sublokasi dan kondisi terpilih.');
                                        }
                                    };
                                }])
                                ->helperText(fn (Get $get) => ($stock = ConsumableStock::find($get('stock_id')))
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
}
