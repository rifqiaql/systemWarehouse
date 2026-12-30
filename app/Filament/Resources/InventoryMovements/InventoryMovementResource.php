<?php

namespace App\Filament\Resources\InventoryMovements;

use App\Filament\Resources\InventoryMovements\Pages\ListInventoryMovements;
use App\Models\InventoryMovement;
use App\Models\Warehouse;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Forms\Components\DatePicker;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\Summarizers\Count;
use Filament\Tables\Columns\Summarizers\Sum;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Gate;
use UnitEnum;

class InventoryMovementResource extends Resource
{
    protected static ?string $model = InventoryMovement::class;
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedClock;
    protected static string|UnitEnum|null $navigationGroup = 'Transaksi Logistik';
    protected static ?string $navigationLabel = 'Riwayat Pergerakan Stok';
    protected static ?int $navigationSort = 4;

    public static function canViewAny(): bool
    {
        return Gate::allows('viewAny', InventoryMovement::class);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn ($query) => $query->with(['item', 'warehouse', 'user', 'reference']))
            ->columns([
                TextColumn::make('row_number')->label('No.')->rowIndex()->alignCenter()->width('4rem'),
                TextColumn::make('created_at')->label('Waktu')->getStateUsing(fn (InventoryMovement $record): string => $record->effective_date?->format('d M Y') ?? ($record->created_at ? $record->created_at->timezone('Asia/Jakarta')->format('d M Y H:i') . ' WIB' : '-'))->sortable(),
                TextColumn::make('movement_type')->label('Aktivitas')->badge()->formatStateUsing(fn (string $state): string => match ($state) {
                    'goods_receipt' => 'Barang masuk',
                    'delivery_order_out' => 'DO keluar',
                    'delivery_order_cancelled' => 'Pembatalan DO',
                    'delivery_order_return' => 'DO return',
                    'warehouse_transfer_out' => 'Mutasi keluar',
                    'warehouse_transfer_in' => 'Mutasi masuk',
                    'stock_adjustment' => 'Penyesuaian stok',
                    'condition_change' => 'Perubahan kondisi',
                    'opening_balance', 'legacy_opening_balance' => 'Saldo awal',
                    default => str($state)->replace('_', ' ')->title()->toString(),
                })->summarize(Count::make()->label('Jumlah Aktivitas')),
                TextColumn::make('item.item_code')->label('Kode Item')->searchable(),
                TextColumn::make('item.name')->label('Barang')->searchable()->wrap(),
                TextColumn::make('warehouse.name')->label('Gudang')->searchable(),
                TextColumn::make('quantity_before')->label('Sebelum')->getStateUsing(fn (InventoryMovement $record): int => $record->quantity_after - $record->quantity_change),
                TextColumn::make('quantity_change')->label('Perubahan')->formatStateUsing(fn ($state, InventoryMovement $record): string => ($state > 0 ? '+' : '') . $state . ' ' . ($record->item?->unit ?? ''))->summarize(Sum::make()->label('Perubahan Bersih')),
                TextColumn::make('quantity_after')->label('Saldo Sesudah'),
                TextColumn::make('reference_number')->label('No. Referensi')->getStateUsing(fn (InventoryMovement $record): ?string => self::referenceNumber($record))->placeholder('-')->badge()->color('info'),
                TextColumn::make('user.name')->label('Petugas')->placeholder('Sistem'),
                TextColumn::make('notes')->label('Alasan / Catatan')->placeholder('-')->wrap()->limit(100),
            ])
            ->filters([
                SelectFilter::make('warehouse_id')
                    ->label('Gudang')
                    ->options(fn (): array => Warehouse::query()
                        ->orderBy('name')
                        ->get(['id', 'code', 'name'])
                        ->mapWithKeys(fn (Warehouse $warehouse): array => [
                            $warehouse->getKey() => trim($warehouse->code . ' — ' . $warehouse->name, ' —'),
                        ])
                        ->all())
                    ->searchable(),
                SelectFilter::make('movement_type')->label('Aktivitas')->options([
                    'goods_receipt' => 'Barang masuk',
                    'delivery_order_out' => 'DO Out',
                    'delivery_order_cancelled' => 'Pembatalan DO',
                    'delivery_order_return' => 'DO Return',
                    'warehouse_transfer_out' => 'Mutasi keluar',
                    'warehouse_transfer_in' => 'Mutasi masuk',
                    'stock_adjustment' => 'Penyesuaian stok',
                    'condition_change' => 'Perubahan kondisi',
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
                                if ($from) $effectiveDateQuery->where('effective_date', '>=', $from);
                                if ($until) $effectiveDateQuery->where('effective_date', '<=', $until);
                            })->orWhere(function (Builder $createdAtQuery) use ($from, $until): void {
                                $createdAtQuery->whereNull('effective_date');
                                if ($from) $createdAtQuery->where('created_at', '>=', $from . ' 00:00:00');
                                if ($until) $createdAtQuery->where('created_at', '<=', $until . ' 23:59:59');
                            });
                        });
                    }),
            ])
            ->defaultSort('created_at', 'desc')
            ->recordActions([])
            ->toolbarActions([]);
    }

    private static function referenceNumber(InventoryMovement $movement): ?string
    {
        $reference = $movement->reference;

        return match (true) {
            $reference instanceof \App\Models\DeliveryOrderOut => $reference->do_number,
            $reference instanceof \App\Models\DeliveryOrderReturn => $reference->return_number,
            $reference instanceof \App\Models\GoodsReceipt => $reference->receipt_number,
            $reference instanceof \App\Models\WarehouseTransfer => $reference->transfer_number,
            $movement->movement_type === 'stock_adjustment' && $movement->reference_id !== null => 'Penyesuaian #' . $movement->reference_id,
            default => null,
        };
    }

    public static function getPages(): array
    {
        return ['index' => ListInventoryMovements::route('/')];
    }
}
