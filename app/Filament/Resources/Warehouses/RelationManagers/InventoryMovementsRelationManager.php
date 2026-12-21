<?php

namespace App\Filament\Resources\Warehouses\RelationManagers;

use App\Models\DeliveryOrderOut;
use App\Models\DeliveryOrderReturn;
use App\Models\GoodsReceipt;
use App\Models\InventoryMovement;
use App\Models\WarehouseTransfer;
use Filament\Forms\Components\DatePicker;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Columns\Summarizers\Count;
use Filament\Tables\Columns\Summarizers\Sum;
use Filament\Tables\Table;
use Filament\Resources\RelationManagers\RelationManager;
use Illuminate\Database\Eloquent\Builder;

class InventoryMovementsRelationManager extends RelationManager
{
    protected static string $relationship = 'inventoryMovements';

    protected static ?string $title = 'Riwayat Stok';

    public function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn ($query) => $query->with(['item', 'user', 'reference']))
            ->heading('Riwayat Pergerakan Stok')
            ->description('Catatan penyesuaian, barang masuk, DO Out/Return, dan mutasi untuk gudang ini. Jumlah aktivitas dan perubahan bersih tersedia di ringkasan tabel.')
            ->columns([
                TextColumn::make('effective_date')
                    ->label('Tanggal')
                    ->date('d M Y')
                    ->placeholder(fn (InventoryMovement $record): string => $record->created_at?->format('d M Y') ?? '-')
                    ->sortable(),
                TextColumn::make('movement_type')
                    ->label('Aktivitas')
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'goods_receipt' => 'Barang masuk',
                        'delivery_order_out' => 'DO Out',
                        'delivery_order_return' => 'DO Return',
                        'warehouse_transfer_out', 'warehouse_transfer_in' => 'Mutasi gudang',
                        'stock_adjustment' => 'Penyesuaian stok',
                        'condition_change' => 'Perubahan kondisi',
                        'opening_balance' => 'Saldo awal',
                        'legacy_opening_balance' => 'Saldo pembuka',
                        default => str($state)->replace('_', ' ')->title()->toString(),
                    })
                    ->summarize(Count::make()->label('Jumlah Aktivitas')),
                TextColumn::make('item.item_code')->label('Kode Item')->searchable()->weight('bold'),
                TextColumn::make('item.name')->label('Barang')->searchable()->wrap(),
                TextColumn::make('storage_location')->label('Sublokasi')->placeholder('Umum'),
                TextColumn::make('condition')
                    ->label('Kondisi')
                    ->badge()
                    ->formatStateUsing(fn (?string $state): string => $state === 'damaged' ? 'Rusak' : 'Baik')
                    ->color(fn (?string $state): string => $state === 'damaged' ? 'danger' : 'success'),
                TextColumn::make('quantity_before')
                    ->label('Sebelum')
                    ->getStateUsing(fn (InventoryMovement $record): int => $record->quantity_after - $record->quantity_change),
                TextColumn::make('quantity_change')
                    ->label('Perubahan')
                    ->formatStateUsing(fn (int $state, InventoryMovement $record): string => ($state > 0 ? '+' : '') . $state . ' ' . ($record->item?->unit ?? ''))
                    ->color(fn (int $state): string => $state < 0 ? 'danger' : 'success')
                    ->summarize(Sum::make()->label('Perubahan Bersih')),
                TextColumn::make('quantity_after')->label('Sesudah'),
                TextColumn::make('reference_label')
                    ->label('Referensi')
                    ->getStateUsing(fn (InventoryMovement $record): ?string => self::referenceLabel($record))
                    ->placeholder('-')
                    ->badge()
                    ->color('info'),
                TextColumn::make('notes')->label('Alasan / Catatan')->placeholder('-')->wrap()->limit(90),
                TextColumn::make('user.name')->label('Petugas')->placeholder('Sistem'),
            ])
            ->filters([
                SelectFilter::make('movement_type')
                    ->label('Jenis Aktivitas')
                    ->options([
                        'stock_adjustment' => 'Penyesuaian stok',
                        'condition_change' => 'Perubahan kondisi',
                        'goods_receipt' => 'Barang masuk',
                        'delivery_order_out' => 'DO Out',
                        'delivery_order_return' => 'DO Return',
                        'warehouse_transfer_out' => 'Mutasi gudang keluar',
                        'warehouse_transfer_in' => 'Mutasi gudang masuk',
                        'opening_balance' => 'Saldo awal',
                        'legacy_opening_balance' => 'Saldo pembuka',
                    ]),
                Filter::make('movement_date')
                    ->label('Rentang tanggal')
                    ->schema([
                        DatePicker::make('from')->label('Dari tanggal'),
                        DatePicker::make('until')->label('Sampai tanggal'),
                    ])
                    ->query(function (Builder $query, array $data): Builder {
                        $from = $data['from'] ?? null;
                        $until = $data['until'] ?? null;
                        if (! $from && ! $until) {
                            return $query;
                        }

                        return $query->where(function (Builder $dateQuery) use ($from, $until): void {
                            $dateQuery->where(function (Builder $effectiveDateQuery) use ($from, $until): void {
                                if ($from) {
                                    $effectiveDateQuery->where('effective_date', '>=', $from);
                                }
                                if ($until) {
                                    $effectiveDateQuery->where('effective_date', '<=', $until);
                                }
                            })->orWhere(function (Builder $createdAtQuery) use ($from, $until): void {
                                $createdAtQuery->whereNull('effective_date');
                                if ($from) {
                                    $createdAtQuery->where('created_at', '>=', $from . ' 00:00:00');
                                }
                                if ($until) {
                                    $createdAtQuery->where('created_at', '<=', $until . ' 23:59:59');
                                }
                            });
                        });
                    }),
            ])
            ->defaultSort('created_at', 'desc')
            ->paginated([10, 25, 50])
            ->defaultPaginationPageOption(25);
    }

    private static function referenceLabel(InventoryMovement $movement): ?string
    {
        $reference = $movement->reference;

        return match (true) {
            $reference instanceof DeliveryOrderOut => $reference->do_number,
            $reference instanceof DeliveryOrderReturn => $reference->return_number,
            $reference instanceof GoodsReceipt => $reference->receipt_number,
            $reference instanceof WarehouseTransfer => $reference->transfer_number,
            $movement->movement_type === 'stock_adjustment' && $movement->reference_id !== null => 'Penyesuaian #' . $movement->reference_id,
            default => null,
        };
    }
}
