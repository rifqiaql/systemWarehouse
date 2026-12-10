<?php

namespace App\Filament\Resources\DeliveryOrderReturns\Pages;

use App\Filament\Resources\DeliveryOrderReturns\DeliveryOrderReturnResource;
use App\Services\ProcessDeliveryOrderReturn as ProcessDeliveryOrderReturnService;
use Filament\Resources\Pages\CreateRecord;

class CreateDeliveryOrderReturn extends CreateRecord
{
    protected static string $resource = DeliveryOrderReturnResource::class;

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }

    protected function afterCreate(): void
    {
        app(ProcessDeliveryOrderReturnService::class)->handle($this->record);
    }
}
