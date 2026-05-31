<?php

namespace App\Filament\Resources\AppKeys\Pages;

use App\Filament\Resources\AppKeys\AppKeyResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditAppKey extends EditRecord
{
    protected static string $resource = AppKeyResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
