<?php

namespace App\Filament\Resources\ClientSmtpConfigs\Pages;

use App\Filament\Resources\ClientSmtpConfigs\ClientSmtpConfigResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditClientSmtpConfig extends EditRecord
{
    protected static string $resource = ClientSmtpConfigResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
