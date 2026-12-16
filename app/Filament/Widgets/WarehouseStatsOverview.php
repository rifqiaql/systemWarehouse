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
        $goodStock = (int) ConsumableStock::query()->where('condition', 'good')->sum('quantity');
        $damagedStock = (int) ConsumableStock::query()->where('condition', 'damaged')->sum('quantity');
        $itemTypesInStock = (int) ConsumableStock::query()->where('quantity', '>', 0)->distinct('item_id')->count('item_id');
        $activeDeliveries = DeliveryOrderOut::whereIn('status', ['dispatched', 'partially_returned'])->count();
        $criticalItems = Item::query()
            ->whereRaw('(SELECT COALESCE(SUM(quantity), 0) FROM consumable_stocks WHERE consumable_stocks.item_id = items.id AND consumable_stocks.condition = ?) < items.minimum_stock', ['good'])
            ->count();

        return [
            Stat::make('Total Stok Baik', number_format($goodStock))
                ->description('Kuantitas tersedia dari semua kategori')
                ->descriptionIcon(Heroicon::OutlinedCheckCircle)
                ->color('success'),

            Stat::make('Total Stok Rusak', number_format($damagedStock))
                ->description('Kuantitas semua kategori yang perlu ditindaklanjuti')
                ->descriptionIcon(Heroicon::OutlinedExclamationTriangle)
                ->color($damagedStock > 0 ? 'warning' : 'gray'),

            Stat::make('Jenis Item Tersedia', number_format($itemTypesInStock))
                ->description('Kode item dengan saldo stok positif')
                ->descriptionIcon(Heroicon::OutlinedCube)
                ->color('info'),

            Stat::make('Surat Jalan DO Aktif', "{$activeDeliveries} Pengiriman")
                ->description('Masih di site atau kembali sebagian')
                ->descriptionIcon(Heroicon::OutlinedTruck)
                ->color('primary'),

            Stat::make('Item Stok Kritis', number_format($criticalItems))
                ->description('Semua kategori di bawah batas minimum')
                ->descriptionIcon(Heroicon::OutlinedExclamationCircle)
                ->color($criticalItems > 0 ? 'danger' : 'success'),
        ];
    }
}
