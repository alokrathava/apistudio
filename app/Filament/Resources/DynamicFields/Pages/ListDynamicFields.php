<?php

namespace App\Filament\Resources\DynamicFields\Pages;

use App\Filament\Resources\DynamicFields\DynamicFieldResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListDynamicFields extends ListRecords
{
    protected static string $resource = DynamicFieldResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
