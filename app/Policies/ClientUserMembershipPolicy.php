<?php

namespace App\Policies;

use App\Policies\Concerns\HasAdminPolicy;

class ClientUserMembershipPolicy
{
    use HasAdminPolicy;

    protected function resourceName(): string
    {
        return 'client_user_membership';
    }
}
