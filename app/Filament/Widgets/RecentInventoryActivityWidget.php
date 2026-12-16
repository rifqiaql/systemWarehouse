<?php

namespace App\Filament\Widgets;

use App\Models\InventoryMovement;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;

class RecentInventoryActivityWidget extends TableWidget
{
    protected static ?int $sort = 4;
    protected int|string|array $columnSpan = 'full';

    public function table(Table $table): Table
    {
        return $table->heading('Aktivitas Stok Terbaru')
            ->query(InventoryMovement::query()->with(['item', 'warehouse', 'user'])->latest())
            ->columns([
                TextColumn::make('created_at')->label('Waktu')->dateTime('d M Y H:i')->sortable(),
                TextColumn::make('movement_type')->label('Aktivitas')->formatStateUsing(fn (string $state): string => match ($state) {
                    'goods_receipt' => 'Barang masuk', 'do_out' => 'DO keluar', 'do_return' => 'DO return',
                    'warehouse_transfer' => 'Mutasi gudang', 'stock_adjustment' => 'Penyesuaian stok',
                    'condition_change' => 'Perubahan kondisi', 'opening_balance', 'legacy_opening_balance' => 'Saldo awal',
                    default => str($state)->replace('_', ' ')->title()->toString(),
                })->badge(),
                TextColumn::make('item.item_code')->label('Kode')->searchable(),
                TextColumn::make('item.name')->label('Barang')->limit(40),
                TextColumn::make('warehouse.name')->label('Gudang'),
                TextColumn::make('quantity_change')->label('Perubahan')->formatStateUsing(fn ($state) => ($state > 0 ? '+' : '') . $state),
                TextColumn::make('quantity_after')->label('Saldo sesudah'),
                TextColumn::make('user.name')->label('Petugas')->placeholder('Sistem'),
                TextColumn::make('notes')->label('Catatan')->limit(35)->placeholder('-'),
            ])->defaultSort('created_at', 'desc')->paginated([10, 25])->defaultPaginationPageOption(10)
            ->emptyStateHeading('Belum ada aktivitas stok');
    }
}
