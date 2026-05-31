<?php

namespace App\Filament\Resources\AppUserMemberships\Pages;

use App\Filament\Resources\AppUserMemberships\AppUserMembershipResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListAppUserMemberships extends ListRecords
{
    protected static string $resource = AppUserMembershipResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
