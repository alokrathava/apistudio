<?php

namespace App\Policies;

use App\Policies\Concerns\HasAdminPolicy;

class ClientSmtpConfigPolicy
{
    use HasAdminPolicy;

    protected function resourceName(): string
    {
        return 'client_smtp_config';
    }
}
