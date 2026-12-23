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
        return [
            'in_transit' => Tab::make('Menunggu Tiba di Workshop')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('status', 'in_transit'))
                ->badge(fn () => DeliveryOrderReturn::query()->where('status', 'in_transit')->count())
                ->badgeColor('warning'),
            'received' => Tab::make('Tiba di Workshop')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('status', 'received'))
                ->badge(fn () => DeliveryOrderReturn::query()->where('status', 'received')->count())
                ->badgeColor('success'),
            'all' => Tab::make('Semua DO Return')
                ->badge(fn () => DeliveryOrderReturn::query()->count()),
        ];
    }

    public function getDefaultActiveTab(): string | int | null
    {
        return 'in_transit';
    }
}
