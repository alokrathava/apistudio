<?php

namespace App\Filament\Resources\MediaCollections\Pages;

use App\Filament\Resources\MediaCollections\MediaCollectionResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListMediaCollections extends ListRecords
{
    protected static string $resource = MediaCollectionResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
