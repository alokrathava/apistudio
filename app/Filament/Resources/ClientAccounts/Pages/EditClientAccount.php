<?php

namespace App\Filament\Resources\ClientAccounts\Pages;

use App\Filament\Resources\ClientAccounts\ClientAccountResource;
use Filament\Actions\DeleteAction;
use Filament\Actions\ForceDeleteAction;
use Filament\Actions\RestoreAction;
use Filament\Resources\Pages\EditRecord;

class EditClientAccount extends EditRecord
{
    protected static string $resource = ClientAccountResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
            ForceDeleteAction::make(),
            RestoreAction::make(),
        ];
    }
}
