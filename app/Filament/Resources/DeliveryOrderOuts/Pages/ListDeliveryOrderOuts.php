<?php

namespace App\Filament\Resources\DeliveryOrderOuts\Pages;

use App\Filament\Resources\DeliveryOrderOuts\DeliveryOrderOutResource;
use App\Models\DeliveryOrderOut;
use Filament\Actions\Action;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Support\Icons\Heroicon;
use Illuminate\Database\Eloquent\Builder;

class ListDeliveryOrderOuts extends ListRecords
{
    protected static string $resource = DeliveryOrderOutResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('create')
                ->label('Buat Surat Jalan Keluar')
                ->icon(Heroicon::OutlinedPlus)
                ->url(fn (): string => DeliveryOrderOutResource::getUrl('create')),
        ];
    }

    public function getTabs(): array
    {
        $counts = DeliveryOrderOut::query()
            ->selectRaw('status, COUNT(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');
        $countStatuses = fn (array $statuses): int => (int) $counts->only($statuses)->sum();

        return [
            'active' => Tab::make('Barang di Lapangan (Aktif)')
                ->modifyQueryUsing(fn (Builder $query) => $query->whereIn('status', ['in_transit', 'arrived', 'dispatched', 'partially_returned']))
                ->badge(fn () => $countStatuses(['in_transit', 'arrived', 'dispatched', 'partially_returned']))
                ->badgeColor('warning'),
            'completed' => Tab::make('Selesai')
                ->modifyQueryUsing(fn (Builder $query) => $query->whereIn('status', ['fully_returned', 'closed']))
                ->badge(fn () => $countStatuses(['fully_returned', 'closed']))
                ->badgeColor('success'),
            'cancelled' => Tab::make('Dibatalkan')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('status', 'cancelled'))
                ->badge(fn () => (int) ($counts['cancelled'] ?? 0))
                ->badgeColor('danger'),
            'all' => Tab::make('Semua Dokumen')
                ->badge(fn () => (int) $counts->sum()),
        ];
    }

    public function getDefaultActiveTab(): string | int | null
    {
        return 'active';
    }
}

