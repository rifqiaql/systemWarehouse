<?php

namespace App\Filament\Widgets;

use App\Models\Warehouse;
use Filament\Widgets\ChartWidget;

class WarehouseStockChartWidget extends ChartWidget
{
    protected static ?int $sort = 3;

    protected int | string | array $columnSpan = 1;

    protected ?string $heading = 'Stok Baik dan Rusak per Gudang';

    protected ?string $description = 'Perbandingan kuantitas stok untuk semua kategori di setiap gudang.';

    protected function getType(): string
    {
        return 'bar';
    }

    protected function getData(): array
    {
        $warehouses = Warehouse::query()
            ->withSum(['consumableStocks as good_quantity' => fn ($query) => $query->where('condition', 'good')], 'quantity')
            ->withSum(['consumableStocks as damaged_quantity' => fn ($query) => $query->where('condition', 'damaged')], 'quantity')
            ->orderBy('code')
            ->get();

        if ($warehouses->isEmpty()) {
            return [];
        }

        return [
            'datasets' => [
                [
                    'label' => 'Stok Baik',
                    'data' => $warehouses->map(fn (Warehouse $warehouse): int => (int) $warehouse->good_quantity)->all(),
                    'backgroundColor' => '#10B981',
                    'borderRadius' => 6,
                ],
                [
                    'label' => 'Stok Rusak',
                    'data' => $warehouses->map(fn (Warehouse $warehouse): int => (int) $warehouse->damaged_quantity)->all(),
                    'backgroundColor' => '#EF4444',
                    'borderRadius' => 6,
                ],
            ],
            'labels' => $warehouses->map(fn (Warehouse $warehouse): string => "{$warehouse->code} · {$warehouse->name}")->all(),
        ];
    }

    protected function getOptions(): array
    {
        return [
            'indexAxis' => 'y',
            'responsive' => true,
            'scales' => [
                'x' => ['beginAtZero' => true],
            ],
            'plugins' => [
                'legend' => ['position' => 'bottom'],
            ],
        ];
    }
}
