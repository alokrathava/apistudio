<?php

namespace App\Filament\Resources\ClientAccounts\Pages;

use App\Filament\Resources\ClientAccounts\ClientAccountResource;
use Filament\Actions\EditAction;
use Filament\Resources\Pages\ViewRecord;

class ViewClientAccount extends ViewRecord
{
    protected static string $resource = ClientAccountResource::class;

    protected function getHeaderActions(): array
    {
        return [
            EditAction::make(),
        ];
    }
}
