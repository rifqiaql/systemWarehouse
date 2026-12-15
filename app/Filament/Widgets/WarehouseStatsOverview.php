<?php

namespace App\Filament\Widgets;

use App\Models\ConsumableStock;
use App\Models\DeliveryOrderOut;
use App\Models\Item;
use Filament\Support\Icons\Heroicon;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class WarehouseStatsOverview extends StatsOverviewWidget
{
    protected static ?int $sort = 1;

    protected function getStats(): array
    {
        $availableTools = (int) ConsumableStock::query()
            ->where('condition', 'good')->whereHas('item', fn ($query) => $query->whereIn('type', ['tools', 'machinery']))->sum('quantity');
        $inUseTools = (int) \App\Models\DoOutConsumableItem::query()
            ->whereHas('item', fn ($query) => $query->whereIn('type', ['tools', 'machinery']))
            ->whereHas('deliveryOrderOut', fn ($query) => $query->whereIn('status', ['dispatched', 'partially_returned']))
            ->selectRaw('COALESCE(SUM(qty_dispatched - qty_returned), 0) as aggregate')->value('aggregate');
        $maintenanceTools = (int) ConsumableStock::query()->where('condition', 'damaged')->whereHas('item', fn ($query) => $query->whereIn('type', ['tools', 'machinery']))->sum('quantity');
        $totalTools = $availableTools + $inUseTools + $maintenanceTools;

        $activeDeliveries = DeliveryOrderOut::whereIn('status', ['dispatched', 'partially_returned'])->count();
        $completedDeliveries = DeliveryOrderOut::whereIn('status', ['fully_returned', 'closed'])->count();

        // Critical consumable count (stock < minimum_stock)
        $criticalConsumables = Item::query()->whereIn('type', ['consumable', 'sparepart', 'tools', 'machinery'])->get()->filter->is_low_stock->count();

        return [
            Stat::make('Alat Tersedia (Ready)', "{$availableTools} / {$totalTools} Unit")
                ->description('Siap dikirim dari gudang')
                ->descriptionIcon(Heroicon::OutlinedCheckCircle)
                ->color('success'),

            Stat::make('Alat di Lapangan (In Use)', "{$inUseTools} Unit")
                ->description('Sedang beroperasi di proyek')
                ->descriptionIcon(Heroicon::OutlinedWrenchScrewdriver)
                ->color('info'),

            Stat::make('Alat Maintenance / Rusak', "{$maintenanceTools} Unit")
                ->description('Perlu perbaikan / servis')
                ->descriptionIcon(Heroicon::OutlinedExclamationTriangle)
                ->color($maintenanceTools > 0 ? 'warning' : 'gray'),

            Stat::make('Surat Jalan DO Aktif', "{$activeDeliveries} Pengiriman")
                ->description('Masih di site atau kembali sebagian')
                ->descriptionIcon(Heroicon::OutlinedTruck)
                ->color('primary'),

            Stat::make('DO Selesai', "{$completedDeliveries} Pengiriman")
                ->description('Kembali lengkap atau penyelesaian sudah dicatat')
                ->descriptionIcon(Heroicon::OutlinedCheckCircle)
                ->color('success'),

            Stat::make('Barang Stok Kritis', "{$criticalConsumables} Item")
                ->description('Semua kategori di bawah batas minimum')
                ->descriptionIcon(Heroicon::OutlinedExclamationCircle)
                ->color($criticalConsumables > 0 ? 'danger' : 'success'),
        ];
    }
}
