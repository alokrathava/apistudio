<?php

namespace App\Policies;

use App\Policies\Concerns\HasAdminPolicy;

class ClientDomainPolicy
{
    use HasAdminPolicy;

    protected function resourceName(): string
    {
        return 'client_domain';
    }
}
