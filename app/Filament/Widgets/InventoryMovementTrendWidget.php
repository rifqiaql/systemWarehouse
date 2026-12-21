<?php

namespace App\Filament\Widgets;

use App\Filament\Widgets\Concerns\InteractsWithWarehouseDashboardFilters;
use Carbon\CarbonPeriod;
use Filament\Support\RawJs;
use Filament\Widgets\ChartWidget;
use Illuminate\Support\Facades\DB;

class InventoryMovementTrendWidget extends ChartWidget
{
    use InteractsWithWarehouseDashboardFilters;

    protected static ?int $sort = 4;

    protected int | string | array $columnSpan = 'full';

    protected ?string $heading = 'Tren Pergerakan Stok';

    protected ?string $description = 'Barang masuk, DO Out, DO Return, dan volume mutasi. Mutasi antar gudang dihitung satu kali pada total perusahaan.';

    protected function getType(): string
    {
        return 'line';
    }

    protected function getData(): array
    {
        [$start, $end] = $this->dashboardMovementDateRange();
        $warehouseId = $this->dashboardWarehouseId();
        $dateSql = $this->dashboardMovementDateSql();
        $transferTypes = $warehouseId === null
            ? ['warehouse_transfer_out']
            : ['warehouse_transfer_out', 'warehouse_transfer_in'];
        $movementTypes = [
            'goods_receipt',
            'delivery_order_out',
            'delivery_order_return',
            ...$transferTypes,
        ];

        if ($warehouseId === -1) {
            return [];
        }

        $movementQuery = DB::table('inventory_movements')
            ->selectRaw("{$dateSql} as movement_day")
            ->selectRaw("SUM(CASE WHEN movement_type = 'goods_receipt' THEN quantity_change ELSE 0 END) as incoming")
            ->selectRaw("SUM(CASE WHEN movement_type = 'delivery_order_out' THEN ABS(quantity_change) ELSE 0 END) as outgoing")
            ->selectRaw("SUM(CASE WHEN movement_type = 'delivery_order_return' THEN quantity_change ELSE 0 END) as returned")
            ->selectRaw("SUM(CASE WHEN movement_type IN ('warehouse_transfer_out', 'warehouse_transfer_in') THEN ABS(quantity_change) ELSE 0 END) as transferred")
            ->whereIn('movement_type', $movementTypes);
        $this->applyDashboardMovementDateFilter($movementQuery, $start, $end);

        $movements = $movementQuery
            ->when($warehouseId !== null, fn ($query) => $query->where('warehouse_id', $warehouseId))
            ->groupByRaw($dateSql)
            ->get()
            ->keyBy('movement_day');

        $labels = [];
        $incoming = [];
        $outgoing = [];
        $returned = [];
        $transferred = [];

        foreach (CarbonPeriod::create($start->toDateString(), $end->toDateString()) as $date) {
            $day = $date->toDateString();
            $row = $movements->get($day);

            $labels[] = $date->format('d M');
            $incoming[] = (int) ($row->incoming ?? 0);
            $outgoing[] = (int) ($row->outgoing ?? 0);
            $returned[] = (int) ($row->returned ?? 0);
            $transferred[] = (int) ($row->transferred ?? 0);
        }

        return [
            'datasets' => [
                ['label' => 'Barang Masuk', 'data' => $incoming, 'borderColor' => '#10B981', 'backgroundColor' => '#10B981', 'tension' => 0.3],
                ['label' => 'DO Out', 'data' => $outgoing, 'borderColor' => '#EF4444', 'backgroundColor' => '#EF4444', 'tension' => 0.3],
                ['label' => 'DO Return', 'data' => $returned, 'borderColor' => '#3B82F6', 'backgroundColor' => '#3B82F6', 'tension' => 0.3],
                ['label' => 'Mutasi', 'data' => $transferred, 'borderColor' => '#9CA3AF', 'backgroundColor' => '#9CA3AF', 'tension' => 0.3],
            ],
            'labels' => $labels,
        ];
    }

    protected function getOptions(): RawJs
    {
        return RawJs::make(<<<'JS'
            {
                maintainAspectRatio: false,
                interaction: { mode: 'index', intersect: false },
                scales: {
                    y: {
                        beginAtZero: true,
                        title: { display: true, text: 'Jumlah unit' },
                    },
                },
                plugins: {
                    legend: { position: 'bottom' },
                    tooltip: {
                        callbacks: {
                            label: (context) => `${context.dataset.label}: ${new Intl.NumberFormat('id-ID').format(context.parsed.y)} unit`,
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
        return '320px';
    }
}
