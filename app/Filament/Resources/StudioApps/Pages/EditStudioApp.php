<?php

namespace App\Filament\Resources\StudioApps\Pages;

use App\Filament\Resources\StudioApps\StudioAppResource;
use Filament\Actions\DeleteAction;
use Filament\Actions\ForceDeleteAction;
use Filament\Actions\RestoreAction;
use Filament\Resources\Pages\EditRecord;

class EditStudioApp extends EditRecord
{
    protected static string $resource = StudioAppResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
            ForceDeleteAction::make(),
            RestoreAction::make(),
        ];
    }
}
