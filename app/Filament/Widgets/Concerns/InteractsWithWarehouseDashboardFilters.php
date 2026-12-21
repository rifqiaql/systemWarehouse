<?php

namespace App\Filament\Widgets\Concerns;

use App\Models\Warehouse;
use Carbon\CarbonImmutable;
use Filament\Widgets\Concerns\InteractsWithPageFilters;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Support\Facades\Gate;

trait InteractsWithWarehouseDashboardFilters
{
    use InteractsWithPageFilters;

    /** Null means all visible warehouses; -1 means the supplied filter is invalid or unauthorized. */
    protected function dashboardWarehouseId(): ?int
    {
        $rawId = $this->pageFilters['warehouse_id'] ?? 'all';

        if (blank($rawId) || $rawId === 'all') {
            return null;
        }

        $warehouseId = filter_var($rawId, FILTER_VALIDATE_INT);
        if ($warehouseId === false || $warehouseId < 1) {
            return -1;
        }

        $warehouse = Warehouse::query()->find($warehouseId);

        return $warehouse && Gate::allows('view', $warehouse) ? $warehouseId : -1;
    }

    protected function applyDashboardWarehouseFilter(Builder $query, string $column = 'warehouse_id'): Builder
    {
        $warehouseId = $this->dashboardWarehouseId();

        if ($warehouseId === -1) {
            return $query->whereRaw('1 = 0');
        }

        if ($warehouseId !== null) {
            $query->where($column, $warehouseId);
        }

        return $query;
    }

    /** @return array{CarbonImmutable, CarbonImmutable} */
    protected function dashboardMovementDateRange(): array
    {
        $period = $this->pageFilters['period'] ?? '30';
        $today = CarbonImmutable::today();

        if ($period === '7') {
            return [$today->subDays(6)->startOfDay(), $today->endOfDay()];
        }

        if ($period === 'custom') {
            $start = $this->parseDashboardDate($this->pageFilters['startDate'] ?? null);
            $end = $this->parseDashboardDate($this->pageFilters['endDate'] ?? null);

            if ($start && $end && $start->lte($end) && $end->lte($today)) {
                return [$start->startOfDay(), $end->endOfDay()];
            }
        }

        return [$today->subDays(29)->startOfDay(), $today->endOfDay()];
    }

    protected function dashboardMovementDateSql(): string
    {
        return 'DATE(COALESCE(effective_date, created_at))';
    }

    protected function applyDashboardMovementDateFilter(Builder|QueryBuilder $query, CarbonImmutable $start, CarbonImmutable $end): Builder|QueryBuilder
    {
        return $query->where(function (Builder|QueryBuilder $dateQuery) use ($start, $end): void {
            $dateQuery->whereBetween('effective_date', [$start->toDateString(), $end->toDateString()])
                ->orWhere(function (Builder|QueryBuilder $createdAtQuery) use ($start, $end): void {
                    $createdAtQuery->whereNull('effective_date')
                        ->whereBetween('created_at', [$start->startOfDay(), $end->endOfDay()]);
                });
        });
    }

    private function parseDashboardDate(mixed $value): ?CarbonImmutable
    {
        if (! is_string($value) || ! preg_match('/^\d{4}-\d{2}-\d{2}$/', $value)) {
            return null;
        }

        try {
            $date = CarbonImmutable::createFromFormat('!Y-m-d', $value);

            return $date && $date->format('Y-m-d') === $value ? $date : null;
        } catch (\Throwable) {
            return null;
        }
    }
}
