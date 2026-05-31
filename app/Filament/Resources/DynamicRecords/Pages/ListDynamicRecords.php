<?php

namespace App\Filament\Resources\DynamicRecords\Pages;

use App\Filament\Resources\DynamicRecords\DynamicRecordResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListDynamicRecords extends ListRecords
{
    protected static string $resource = DynamicRecordResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
