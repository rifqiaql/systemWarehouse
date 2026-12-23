<?php

namespace App\Filament\Resources\DeliveryOrderReturns\Pages;

use App\Filament\Resources\DeliveryOrderReturns\DeliveryOrderReturnResource;
use Filament\Resources\Pages\CreateRecord;

class CreateDeliveryOrderReturn extends CreateRecord
{
    protected static string $resource = DeliveryOrderReturnResource::class;

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $data['status'] = 'in_transit';

        return $data;
    }
}
