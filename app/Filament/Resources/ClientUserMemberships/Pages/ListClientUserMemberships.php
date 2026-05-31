<?php

namespace App\Filament\Resources\ClientUserMemberships\Pages;

use App\Filament\Resources\ClientUserMemberships\ClientUserMembershipResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListClientUserMemberships extends ListRecords
{
    protected static string $resource = ClientUserMembershipResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
