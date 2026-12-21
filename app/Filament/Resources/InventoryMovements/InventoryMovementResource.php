<?php

namespace App\Filament\Resources\InventoryMovements;

use App\Filament\Resources\InventoryMovements\Pages\ListInventoryMovements;
use App\Models\InventoryMovement;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use UnitEnum;

class InventoryMovementResource extends Resource
{
    protected static ?string $model = InventoryMovement::class;
    protected static string|BackedEnum|null $navigationIcon = null;
    protected static string|UnitEnum|null $navigationGroup = null;
    protected static ?string $navigationLabel = 'Riwayat Pergerakan Stok';
    protected static bool $shouldRegisterNavigation = false;

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn ($query) => $query->with(['item', 'warehouse', 'user']))
            ->columns([
                TextColumn::make('effective_date')->label('Tanggal')->date('d M Y')->placeholder(fn (InventoryMovement $record): string => $record->created_at?->format('d M Y') ?? '-')->sortable(),
                TextColumn::make('movement_type')->label('Aktivitas')->badge()->formatStateUsing(fn (string $state): string => match ($state) {
                    'goods_receipt' => 'Barang masuk',
                    'delivery_order_out' => 'DO keluar',
                    'delivery_order_return' => 'DO return',
                    'warehouse_transfer_out', 'warehouse_transfer_in' => 'Mutasi gudang',
                    'stock_adjustment' => 'Penyesuaian stok',
                    'condition_change' => 'Perubahan kondisi',
                    'opening_balance', 'legacy_opening_balance' => 'Saldo awal',
                    default => str($state)->replace('_', ' ')->title()->toString(),
                }),
                TextColumn::make('item.item_code')->label('Kode Item')->searchable(),
                TextColumn::make('item.name')->label('Barang')->searchable()->wrap(),
                TextColumn::make('warehouse.name')->label('Gudang')->searchable(),
                TextColumn::make('quantity_change')->label('Perubahan')->formatStateUsing(fn ($state, InventoryMovement $record): string => ($state > 0 ? '+' : '') . $state . ' ' . ($record->item?->unit ?? '')),
                TextColumn::make('quantity_after')->label('Saldo Sesudah'),
                TextColumn::make('user.name')->label('Petugas')->placeholder('Sistem'),
                TextColumn::make('notes')->label('Catatan')->placeholder('-')->wrap(),
            ])
            ->defaultSort('created_at', 'desc')
            ->recordActions([])
            ->toolbarActions([]);
    }

    public static function getPages(): array
    {
        return ['index' => ListInventoryMovements::route('/')];
    }
}
