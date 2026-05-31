<?php

namespace App\Filament\Resources\StudioApps\Pages;

use App\Filament\Resources\StudioApps\StudioAppResource;
use Filament\Actions\EditAction;
use Filament\Resources\Pages\ViewRecord;

class ViewStudioApp extends ViewRecord
{
    protected static string $resource = StudioAppResource::class;

    protected function getHeaderActions(): array
    {
        return [
            EditAction::make(),
        ];
    }
}
