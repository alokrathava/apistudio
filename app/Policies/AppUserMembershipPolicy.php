<?php

namespace App\Policies;

use App\Policies\Concerns\HasAdminPolicy;

class AppUserMembershipPolicy
{
    use HasAdminPolicy;

    protected function resourceName(): string
    {
        return 'app_user_membership';
    }
}
