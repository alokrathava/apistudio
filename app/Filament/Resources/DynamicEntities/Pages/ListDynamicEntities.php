<?php

namespace App\Filament\Resources\DynamicEntities\Pages;

use App\Filament\Resources\DynamicEntities\DynamicEntityResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListDynamicEntities extends ListRecords
{
    protected static string $resource = DynamicEntityResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
