<?php

namespace App\Filament\Resources\DeliveryOrderOuts\Pages;

use App\Filament\Resources\DeliveryOrderOuts\DeliveryOrderOutResource;
use Filament\Resources\Pages\EditRecord;

class EditDeliveryOrderOut extends EditRecord
{
    protected static string $resource = DeliveryOrderOutResource::class;

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }
}
