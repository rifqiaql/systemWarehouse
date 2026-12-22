<?php

namespace App\Filament\Resources\DeliveryOrderOuts\Pages;

use App\Filament\Resources\DeliveryOrderOuts\DeliveryOrderOutResource;
use App\Models\DeliveryOrderOut;
use App\Models\Project;
use App\Services\DispatchDeliveryOrderOut as DispatchDeliveryOrderOutService;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Support\Facades\DB;

class CreateDeliveryOrderOut extends CreateRecord
{
    protected static string $resource = DeliveryOrderOutResource::class;

    protected static bool $canCreateAnother = false;

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        DB::transaction(function () use (&$data): void {
            $project = Project::query()
                ->lockForUpdate()
                ->findOrFail($data['project_id']);

            $data['project_sequence'] = ((int) DeliveryOrderOut::query()
                ->where('project_id', $project->id)
                ->max('project_sequence')) + 1;
        });

        return $data;
    }

    protected function afterCreate(): void
    {
        app(DispatchDeliveryOrderOutService::class)->handle($this->record);
    }
}
