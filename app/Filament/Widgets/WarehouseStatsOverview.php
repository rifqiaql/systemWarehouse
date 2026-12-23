<?php

namespace App\Filament\Widgets;

use App\Models\ConsumableStock;
use App\Models\DeliveryOrderOut;
use App\Models\Item;
use App\Filament\Widgets\Concerns\InteractsWithWarehouseDashboardFilters;
use Filament\Support\Icons\Heroicon;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Illuminate\Support\Facades\Gate;

class WarehouseStatsOverview extends StatsOverviewWidget
{
    use InteractsWithWarehouseDashboardFilters;

    protected static ?int $sort = 2;

    protected function getStats(): array
    {
        $stockTotals = $this->applyDashboardWarehouseFilter(ConsumableStock::query())
            ->selectRaw(
                'COALESCE(SUM(CASE WHEN condition = ? THEN quantity ELSE 0 END), 0) as good_quantity,
                 COALESCE(SUM(CASE WHEN condition = ? THEN quantity ELSE 0 END), 0) as damaged_quantity',
                ['good', 'damaged'],
            )->first();
        $goodStock = (int) $stockTotals->good_quantity;
        $damagedStock = (int) $stockTotals->damaged_quantity;

        $configuredThresholds = Item::query()
            ->where('type', 'consumable')
            ->where('minimum_stock', '>', 0)
            ->exists();
        $criticalItems = null;
        if ($configuredThresholds) {
            $warehouseId = $this->dashboardWarehouseId();
            $criticalQuery = Item::query()
                ->where('type', 'consumable')
                ->where('minimum_stock', '>', 0)
                ->whereRaw('(SELECT COALESCE(SUM(quantity), 0) FROM consumable_stocks WHERE consumable_stocks.item_id = items.id AND consumable_stocks.condition = ?' . ($warehouseId !== null && $warehouseId !== -1 ? ' AND consumable_stocks.warehouse_id = ?' : '') . ') < items.minimum_stock',
                    $warehouseId !== null && $warehouseId !== -1 ? ['good', $warehouseId] : ['good']);

            if ($warehouseId === -1) {
                $criticalQuery->whereRaw('1 = 0');
            }

            $criticalItems = $criticalQuery->count();
        }

        $stats = [
            Stat::make('Total Stok Baik', number_format($goodStock))
                ->description('Unit kondisi baik pada cakupan gudang terpilih')
                ->descriptionIcon(Heroicon::OutlinedCheckCircle)
                ->color('success'),
            Stat::make('Total Stok Rusak', number_format($damagedStock))
                ->description('Unit yang perlu diperiksa atau diperbaiki')
                ->descriptionIcon(Heroicon::OutlinedExclamationTriangle)
                ->color($damagedStock > 0 ? 'danger' : 'gray'),
            Stat::make('Stok Kritis', $criticalItems === null ? 'Belum diatur' : number_format($criticalItems))
                ->description($criticalItems === null
                    ? 'Batas minimum Consumable belum diatur'
                    : 'Consumable di bawah batas minimum pada cakupan terpilih')
                ->descriptionIcon(Heroicon::OutlinedExclamationCircle)
                ->color($criticalItems === null ? 'gray' : ($criticalItems > 0 ? 'warning' : 'success')),
        ];

        if (Gate::allows('viewAny', DeliveryOrderOut::class)) {
            $activeDeliveriesQuery = DeliveryOrderOut::query()
                ->whereIn('status', ['in_transit', 'arrived', 'dispatched', 'partially_returned'])
                ->whereHas('consumableItems', fn ($lineQuery) => $lineQuery
                    ->whereColumn('qty_returned', '<', 'qty_dispatched')
                    ->whereHas('item', fn ($itemQuery) => $itemQuery->whereIn('type', ['tools', 'machinery'])));

            $warehouseId = $this->dashboardWarehouseId();
            if ($warehouseId === -1) {
                $activeDeliveriesQuery->whereRaw('1 = 0');
            } elseif ($warehouseId !== null) {
                $activeDeliveriesQuery->where('source_warehouse_id', $warehouseId);
            }

            array_splice($stats, 1, 0, [
                Stat::make('DO Menunggu Pengembalian', number_format($activeDeliveriesQuery->count()))
                    ->description('DO dengan Tools/Machinery yang belum kembali lengkap')
                    ->descriptionIcon(Heroicon::OutlinedTruck)
                    ->color('primary'),
            ]);
        }

        return $stats;
    }
}
