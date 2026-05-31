<?php

namespace App\Policies;

use App\Policies\Concerns\HasAdminPolicy;

class ClientAccountPolicy
{
    use HasAdminPolicy;

    protected function resourceName(): string
    {
        return 'client_account';
    }
}
