<?php

namespace App\Filament\Resources\ClientSmtpConfigs\Pages;

use App\Filament\Resources\ClientSmtpConfigs\ClientSmtpConfigResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListClientSmtpConfigs extends ListRecords
{
    protected static string $resource = ClientSmtpConfigResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
