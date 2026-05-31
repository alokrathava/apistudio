<?php

namespace App\Filament\Resources\ClientDomains\Pages;

use App\Filament\Resources\ClientDomains\ClientDomainResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListClientDomains extends ListRecords
{
    protected static string $resource = ClientDomainResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
