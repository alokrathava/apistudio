<?php

namespace App\Filament\Resources\ClientUserMemberships\Pages;

use App\Filament\Resources\ClientUserMemberships\ClientUserMembershipResource;
use Filament\Resources\Pages\CreateRecord;

class CreateClientUserMembership extends CreateRecord
{
    protected static string $resource = ClientUserMembershipResource::class;
}
