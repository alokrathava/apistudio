<?php

namespace App\Policies;

use App\Policies\Concerns\HasAdminPolicy;

class ClientSubscriptionPolicy
{
    use HasAdminPolicy;

    protected function resourceName(): string
    {
        return 'client_subscription';
    }
}
