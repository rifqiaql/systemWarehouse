<?php

namespace App\Filament\Widgets;

use App\Models\ConsumableStock;
use Filament\Support\RawJs;
use Filament\Widgets\ChartWidget;

class StockConditionChartWidget extends ChartWidget
{
    protected static ?int $sort = 1;

    protected int | string | array $columnSpan = 'full';

    protected ?string $heading = 'Kondisi Total Stok';

    protected ?string $description = 'Perbandingan jumlah unit dengan kondisi baik dan rusak di semua gudang.';

    protected function getType(): string
    {
        return 'bar';
    }

    protected function getData(): array
    {
        $good = (int) ConsumableStock::query()->where('condition', 'good')->sum('quantity');
        $damaged = (int) ConsumableStock::query()->where('condition', 'damaged')->sum('quantity');

        return [
            'datasets' => [
                [
                    'label' => 'Baik · ' . number_format($good, 0, ',', '.') . ' unit',
                    'data' => [$good],
                    'backgroundColor' => '#10B981',
                    'borderRadius' => 8,
                    'barThickness' => 42,
                ],
                [
                    'label' => 'Rusak · ' . number_format($damaged, 0, ',', '.') . ' unit',
                    'data' => [$damaged],
                    'backgroundColor' => '#EF4444',
                    'borderRadius' => 8,
                    'barThickness' => 42,
                ],
            ],
            'labels' => ['Semua Gudang'],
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
                        title: {
                            display: true,
                            text: 'Jumlah unit',
                        },
                    },
                    y: {
                        stacked: true,
                        grid: { display: false },
                    },
                },
                plugins: {
                    legend: { position: 'bottom' },
                    tooltip: {
                        callbacks: {
                            label: (context) => `${context.dataset.label.split(' · ')[0]}: ${new Intl.NumberFormat('id-ID').format(context.parsed.x)} unit`,
                        },
                    },
                },
            }
        JS);
    }

    protected function getMaxHeight(): ?string
    {
        return '220px';
    }
}
