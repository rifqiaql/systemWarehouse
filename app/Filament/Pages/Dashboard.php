<?php

namespace App\Filament\Pages;

use App\Models\Warehouse;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Pages\Dashboard as BaseDashboard;
use Filament\Pages\Dashboard\Concerns\HasFiltersForm;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Support\Facades\Gate;

class Dashboard extends BaseDashboard
{
    use HasFiltersForm;

    protected static bool $isDiscovered = false;

    protected static ?string $title = 'Dashboard';

    protected ?string $subheading = 'Overview of Warehouse & Logistics Operations';

    public function filtersForm(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Filter Dashboard')
                ->schema([
                    Select::make('warehouse_id')
                        ->label('Gudang')
                        ->options(fn (): array => ['all' => 'Semua Gudang'] + Warehouse::query()
                            ->orderBy('code')
                            ->get()
                            ->filter(fn (Warehouse $warehouse): bool => Gate::allows('view', $warehouse))
                            ->mapWithKeys(fn (Warehouse $warehouse): array => [$warehouse->id => "{$warehouse->code} — {$warehouse->name}"])
                            ->all())
                        ->default('all')
                        ->selectablePlaceholder(false)
                        ->searchable()
                        ->live(),
                    Select::make('period')
                        ->label('Periode Aktivitas')
                        ->options([
                            '7' => '7 hari terakhir',
                            '30' => '30 hari terakhir',
                            'custom' => 'Rentang tanggal khusus',
                        ])
                        ->default('30')
                        ->selectablePlaceholder(false)
                        ->live(),
                    DatePicker::make('startDate')
                        ->label('Dari tanggal')
                        ->default(now()->subDays(29))
                        ->maxDate(now())
                        ->visible(fn (Get $get): bool => $get('period') === 'custom'),
                    DatePicker::make('endDate')
                        ->label('Sampai tanggal')
                        ->default(now())
                        ->maxDate(now())
                        ->visible(fn (Get $get): bool => $get('period') === 'custom'),
                ])
                // Keep the filter controls inside a full-width section. A 4-column
                // grid was collapsing the searchable warehouse select at desktop widths.
                ->columns(['default' => 1, 'md' => 2])
                ->columnSpanFull()
                ->compact(),
        ]);
    }

    public function getWidgets(): array
    {
        return [
            \App\Filament\Widgets\WarehouseStatsOverview::class,
            \App\Filament\Widgets\WarehouseStockChartWidget::class,
            \App\Filament\Widgets\InventoryMovementTrendWidget::class,
            \App\Filament\Widgets\ActiveDeliveryOrdersWidget::class,
            \App\Filament\Widgets\DamagedStockWidget::class,
            \App\Filament\Widgets\RecentInventoryActivityWidget::class,
        ];
    }
}
