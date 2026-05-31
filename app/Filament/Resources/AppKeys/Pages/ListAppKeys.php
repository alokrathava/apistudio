<?php

namespace App\Filament\Resources\AppKeys\Pages;

use App\Filament\Resources\AppKeys\AppKeyResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListAppKeys extends ListRecords
{
    protected static string $resource = AppKeyResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
