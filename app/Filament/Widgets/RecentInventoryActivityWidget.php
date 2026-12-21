<?php

namespace App\Filament\Widgets;

use App\Filament\Resources\InventoryMovements\InventoryMovementResource;
use App\Filament\Widgets\Concerns\InteractsWithWarehouseDashboardFilters;
use App\Models\DeliveryOrderOut;
use App\Models\InventoryMovement;
use Filament\Actions\Action;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;
use Illuminate\Support\Facades\Gate;

class RecentInventoryActivityWidget extends TableWidget
{
    use InteractsWithWarehouseDashboardFilters;

    protected static ?int $sort = 7;
    protected int|string|array $columnSpan = 'full';

    public function table(Table $table): Table
    {
        [$start, $end] = $this->dashboardMovementDateRange();
        $query = InventoryMovement::query()->with(['item', 'warehouse', 'user'])
            ->whereNotIn('movement_type', ['opening_balance', 'legacy_opening_balance'])
            ->orderByRaw($this->dashboardMovementDateSql() . ' DESC')->orderByDesc('id');
        $this->applyDashboardMovementDateFilter($query, $start, $end);
        $this->applyDashboardWarehouseFilter($query);
        if (! Gate::allows('viewAny', DeliveryOrderOut::class)) {
            $query->whereNotIn('movement_type', ['delivery_order_out', 'delivery_order_return']);
        }

        return $table->heading('Aktivitas Terbaru')
            ->description('10 pergerakan stok terbaru sesuai periode dan gudang terpilih.')
            ->query($query->limit(10))
            ->columns([
                TextColumn::make('effective_date')->label('Tanggal')->date('d M Y')->placeholder(fn (InventoryMovement $record): string => $record->created_at?->format('d M Y') ?? '-')->sortable(),
                TextColumn::make('movement_type')->label('Aktivitas')->formatStateUsing(fn (string $state): string => match ($state) {
                    'goods_receipt' => 'Barang masuk', 'delivery_order_out' => 'DO keluar', 'delivery_order_return' => 'DO return',
                    'warehouse_transfer_out', 'warehouse_transfer_in' => 'Mutasi gudang', 'stock_adjustment' => 'Penyesuaian stok',
                    'condition_change' => 'Perubahan kondisi', 'opening_balance', 'legacy_opening_balance' => 'Saldo awal',
                    default => str($state)->replace('_', ' ')->title()->toString(),
                })->badge(),
                TextColumn::make('item.item_code')->label('Kode')->searchable(),
                TextColumn::make('item.name')->label('Barang')->limit(40),
                TextColumn::make('warehouse.name')->label('Gudang'),
                TextColumn::make('quantity_change')->label('Perubahan')->formatStateUsing(fn ($state, InventoryMovement $record): string => ($state > 0 ? '+' : '') . $state . ' ' . ($record->item?->unit ?? '')),
                TextColumn::make('warehouse.name')->label('Gudang'),
                TextColumn::make('user.name')->label('Petugas')->placeholder('Sistem')->toggleable(),
            ])->paginated(false)
            ->headerActions(Gate::allows('viewAny', InventoryMovement::class) ? [
                Action::make('all_movements')->label('Lihat Riwayat Lengkap')->url(InventoryMovementResource::getUrl('index'))->color('gray'),
            ] : [])
            ->emptyStateHeading('Belum ada aktivitas stok');
    }
}
