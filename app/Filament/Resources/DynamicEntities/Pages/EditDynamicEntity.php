<?php

namespace App\Filament\Resources\DynamicEntities\Pages;

use App\Filament\Resources\DynamicEntities\DynamicEntityResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditDynamicEntity extends EditRecord
{
    protected static string $resource = DynamicEntityResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
