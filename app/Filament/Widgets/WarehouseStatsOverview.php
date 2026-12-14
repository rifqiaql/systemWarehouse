<?php

namespace App\Filament\Widgets;

use App\Models\ConsumableStock;
use App\Models\DeliveryOrderOut;
use App\Models\Item;
use App\Models\ToolAsset;
use Filament\Support\Icons\Heroicon;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class WarehouseStatsOverview extends StatsOverviewWidget
{
    protected static ?int $sort = 1;

    protected function getStats(): array
    {
        $ownedTools = ToolAsset::where('ownership_type', 'owned');
        $totalTools = (clone $ownedTools)->count();
        $availableTools = (clone $ownedTools)->where('current_status', 'available')->count();
        $inUseTools = (clone $ownedTools)->where('current_status', 'in_use')->count();
        $maintenanceTools = (clone $ownedTools)->where('current_status', 'maintenance')->count();

        $activeDeliveries = DeliveryOrderOut::whereIn('status', ['dispatched', 'partially_returned'])->count();
        $completedDeliveries = DeliveryOrderOut::whereIn('status', ['fully_returned', 'closed'])->count();

        // Critical consumable count (stock < minimum_stock)
        $criticalConsumables = Item::where('type', 'consumable')->get()->filter->is_low_stock->count();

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

            Stat::make('Material Stok Kritis', "{$criticalConsumables} Item")
                ->description('Di bawah batas minimum')
                ->descriptionIcon(Heroicon::OutlinedExclamationCircle)
                ->color($criticalConsumables > 0 ? 'danger' : 'success'),
        ];
    }
}
