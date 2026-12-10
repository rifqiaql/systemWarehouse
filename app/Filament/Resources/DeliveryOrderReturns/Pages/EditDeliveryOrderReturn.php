<?php

namespace App\Filament\Resources\DeliveryOrderReturns\Pages;

use App\Filament\Resources\DeliveryOrderReturns\DeliveryOrderReturnResource;
use Filament\Resources\Pages\EditRecord;

class EditDeliveryOrderReturn extends EditRecord
{
    protected static string $resource = DeliveryOrderReturnResource::class;

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }
}
