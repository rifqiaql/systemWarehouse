<?php

namespace App\Filament\Resources\DeliveryOrderReturns\Pages;

use App\Filament\Resources\DeliveryOrderReturns\DeliveryOrderReturnResource;
use App\Models\DeliveryOrderReturn;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Illuminate\Database\Eloquent\Builder;

class ListDeliveryOrderReturns extends ListRecords
{
    protected static string $resource = DeliveryOrderReturnResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()->label('Catat Pengembalian Barang'),
        ];
    }

    public function getTabs(): array
    {
        if (! DeliveryOrderReturn::arrivalSchemaReady()) {
            return [];
        }

        $counts = DeliveryOrderReturn::query()
            ->selectRaw('status, COUNT(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        return [
            'in_transit' => Tab::make('Menunggu Tiba di Workshop')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('status', 'in_transit'))
                ->badge(fn () => (int) ($counts['in_transit'] ?? 0))
                ->badgeColor('warning'),
            'received' => Tab::make('Tiba di Workshop')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('status', 'received'))
                ->badge(fn () => (int) ($counts['received'] ?? 0))
                ->badgeColor('success'),
            'all' => Tab::make('Semua DO Return')
                ->badge(fn () => (int) $counts->sum()),
        ];
    }

    public function getDefaultActiveTab(): string | int | null
    {
        return DeliveryOrderReturn::arrivalSchemaReady() ? 'in_transit' : null;
    }

    public function getSubheading(): string | \Illuminate\Contracts\Support\Htmlable | null
    {
        return DeliveryOrderReturn::arrivalSchemaReady()
            ? 'Konfirmasi penerimaan melalui tab Menunggu Tiba di Workshop.'
            : 'Data lama ditampilkan. Jalankan php artisan migrate untuk mengaktifkan konfirmasi kedatangan.';
    }
}
