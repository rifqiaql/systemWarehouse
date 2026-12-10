<?php

namespace App\Filament\Resources\DeliveryOrderOuts\Pages;

use App\Filament\Resources\DeliveryOrderOuts\DeliveryOrderOutResource;
use App\Models\DeliveryOrderOut;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Illuminate\Database\Eloquent\Builder;

class ListDeliveryOrderOuts extends ListRecords
{
    protected static string $resource = DeliveryOrderOutResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()->label('Buat Surat Jalan Keluar'),
        ];
    }

    public function getTabs(): array
    {
        return [
            'active' => Tab::make('Barang di Lapangan (Aktif)')
                ->modifyQueryUsing(fn (Builder $query) => $query->whereIn('status', ['dispatched', 'partially_returned']))
                ->badge(fn () => DeliveryOrderOut::whereIn('status', ['dispatched', 'partially_returned'])->count())
                ->badgeColor('warning'),
            'completed' => Tab::make('Selesai')
                ->modifyQueryUsing(fn (Builder $query) => $query->whereIn('status', ['fully_returned', 'closed']))
                ->badge(fn () => DeliveryOrderOut::whereIn('status', ['fully_returned', 'closed'])->count())
                ->badgeColor('success'),
            'all' => Tab::make('Semua Dokumen')
                ->badge(fn () => DeliveryOrderOut::count()),
        ];
    }

    public function getDefaultActiveTab(): string | int | null
    {
        return 'active';
    }
}

