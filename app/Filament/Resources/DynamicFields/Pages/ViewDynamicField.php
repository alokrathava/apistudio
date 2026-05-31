<?php

namespace App\Filament\Resources\DynamicFields\Pages;

use App\Filament\Resources\DynamicFields\DynamicFieldResource;
use Filament\Actions\EditAction;
use Filament\Resources\Pages\ViewRecord;

class ViewDynamicField extends ViewRecord
{
    protected static string $resource = DynamicFieldResource::class;

    protected function getHeaderActions(): array
    {
        return [
            EditAction::make(),
        ];
    }
}
