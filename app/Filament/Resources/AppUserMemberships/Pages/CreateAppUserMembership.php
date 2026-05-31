<?php

namespace App\Filament\Resources\AppUserMemberships\Pages;

use App\Filament\Resources\AppUserMemberships\AppUserMembershipResource;
use Filament\Resources\Pages\CreateRecord;

class CreateAppUserMembership extends CreateRecord
{
    protected static string $resource = AppUserMembershipResource::class;
}
