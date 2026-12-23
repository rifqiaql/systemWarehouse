<?php

namespace App\Filament\Resources\DeliveryOrderOuts\Pages;

use App\Filament\Resources\DeliveryOrderOuts\DeliveryOrderOutResource;
use App\Services\DispatchDeliveryOrderOut as DispatchDeliveryOrderOutService;
use Filament\Resources\Pages\CreateRecord;

class CreateDeliveryOrderOut extends CreateRecord
{
    protected static string $resource = DeliveryOrderOutResource::class;

    protected static bool $canCreateAnother = false;

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }

    protected function afterCreate(): void
    {
        app(DispatchDeliveryOrderOutService::class)->handle($this->record);
    }
}
