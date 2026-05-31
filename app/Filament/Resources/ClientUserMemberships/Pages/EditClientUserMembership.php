<?php

namespace App\Filament\Resources\ClientUserMemberships\Pages;

use App\Filament\Resources\ClientUserMemberships\ClientUserMembershipResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditClientUserMembership extends EditRecord
{
    protected static string $resource = ClientUserMembershipResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
