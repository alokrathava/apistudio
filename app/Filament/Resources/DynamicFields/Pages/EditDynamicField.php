<?php

namespace App\Filament\Resources\DynamicFields\Pages;

use App\Filament\Resources\DynamicFields\DynamicFieldResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditDynamicField extends EditRecord
{
    protected static string $resource = DynamicFieldResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
