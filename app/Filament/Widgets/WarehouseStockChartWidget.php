<?php

namespace App\Filament\Widgets;

use App\Models\Warehouse;
use App\Filament\Widgets\Concerns\InteractsWithWarehouseDashboardFilters;
use Filament\Support\RawJs;
use Filament\Widgets\ChartWidget;

class WarehouseStockChartWidget extends ChartWidget
{
    use InteractsWithWarehouseDashboardFilters;

    protected static ?int $sort = 3;

    protected int | string | array $columnSpan = 'full';

    protected ?string $heading = 'Distribusi Stok per Gudang';

    protected ?string $description = 'Perbandingan kuantitas stok untuk semua kategori di setiap gudang.';

    protected function getType(): string
    {
        return 'bar';
    }

    protected function getData(): array
    {
        $warehouseId = $this->dashboardWarehouseId();
        $warehouses = Warehouse::query()
            ->when($warehouseId === -1, fn ($query) => $query->whereRaw('1 = 0'))
            ->when(is_int($warehouseId) && $warehouseId > 0, fn ($query) => $query->whereKey($warehouseId))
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
                    'borderSkipped' => false,
                ],
                [
                    'label' => 'Stok Rusak',
                    'data' => $warehouses->map(fn (Warehouse $warehouse): int => (int) $warehouse->damaged_quantity)->all(),
                    'backgroundColor' => '#EF4444',
                    'borderRadius' => 6,
                    'borderSkipped' => false,
                ],
            ],
            'labels' => $warehouses->map(fn (Warehouse $warehouse): string => "{$warehouse->code} · {$warehouse->name}")->all(),
        ];
    }

    protected function getOptions(): RawJs
    {
        return RawJs::make(<<<'JS'
            {
                indexAxis: 'y',
                maintainAspectRatio: false,
                scales: {
                    x: {
                        stacked: true,
                        beginAtZero: true,
                        title: { display: true, text: 'Jumlah unit' },
                    },
                    y: { stacked: true, grid: { display: false } },
                },
                plugins: {
                    legend: { position: 'bottom' },
                    tooltip: {
                        callbacks: {
                            label: (context) => `${context.dataset.label}: ${new Intl.NumberFormat('id-ID').format(context.parsed.x)} unit`,
                        },
                    },
                },
            }
        JS);
    }

    public function updatedPageFilters(): void
    {
        $this->cachedData = null;
        $this->updateChartData();
    }

    protected function getMaxHeight(): ?string
    {
        return '360px';
    }
}
