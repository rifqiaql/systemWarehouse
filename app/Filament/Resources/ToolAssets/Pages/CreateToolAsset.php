<?php

namespace App\Filament\Resources\ToolAssets\Pages;

use App\Filament\Resources\ToolAssets\ToolAssetResource;
use Filament\Resources\Pages\CreateRecord;

class CreateToolAsset extends CreateRecord
{
    protected static string $resource = ToolAssetResource::class;

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }
}
