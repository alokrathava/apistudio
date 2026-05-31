<?php

namespace App\Filament\Resources\StudioApps\Pages;

use App\Filament\Resources\StudioApps\StudioAppResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListStudioApps extends ListRecords
{
    protected static string $resource = StudioAppResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
