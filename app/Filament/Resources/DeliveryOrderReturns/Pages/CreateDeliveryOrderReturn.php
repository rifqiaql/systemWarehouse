<?php

namespace App\Filament\Resources\DeliveryOrderReturns\Pages;

use App\Filament\Resources\DeliveryOrderReturns\DeliveryOrderReturnResource;
use App\Models\DeliveryOrderOut;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Validation\ValidationException;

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
        $doOut = DeliveryOrderOut::query()->findOrFail($data['do_out_id']);
        // The legacy header requires one warehouse. Stock is restored using
        // each selected DO Out line's warehouse when the return arrives.
        $data['destination_warehouse_id'] = $doOut->source_warehouse_id
            ?? $doOut->consumableItems()->whereNotNull('warehouse_id')->orderBy('id')->value('warehouse_id');

        if (! $data['destination_warehouse_id']) {
            throw ValidationException::withMessages([
                'do_out_id' => 'Gudang asal belum tercatat pada DO Out ini.',
            ]);
        }

        return $data;
    }
}
