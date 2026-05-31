<?php

namespace App\Filament\Resources\DynamicEntities\Pages;

use App\Filament\Resources\DynamicEntities\DynamicEntityResource;
use Filament\Actions\EditAction;
use Filament\Resources\Pages\ViewRecord;

class ViewDynamicEntity extends ViewRecord
{
    protected static string $resource = DynamicEntityResource::class;

    protected function getHeaderActions(): array
    {
        return [
            EditAction::make(),
        ];
    }
}
