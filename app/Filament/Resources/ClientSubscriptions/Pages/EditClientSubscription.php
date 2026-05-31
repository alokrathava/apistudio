<?php

namespace App\Filament\Resources\ClientSubscriptions\Pages;

use App\Filament\Resources\ClientSubscriptions\ClientSubscriptionResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditClientSubscription extends EditRecord
{
    protected static string $resource = ClientSubscriptionResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
