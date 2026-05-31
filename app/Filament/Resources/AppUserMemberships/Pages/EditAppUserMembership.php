<?php

namespace App\Filament\Resources\AppUserMemberships\Pages;

use App\Filament\Resources\AppUserMemberships\AppUserMembershipResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditAppUserMembership extends EditRecord
{
    protected static string $resource = AppUserMembershipResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
