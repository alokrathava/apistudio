<?php

namespace App\Filament\Resources\ClientDomains\Pages;

use App\Filament\Resources\ClientDomains\ClientDomainResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditClientDomain extends EditRecord
{
    protected static string $resource = ClientDomainResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
