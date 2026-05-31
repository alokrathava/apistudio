<?php

namespace App\Policies;

use App\Policies\Concerns\HasAdminPolicy;

class DevicePolicy
{
    use HasAdminPolicy;

    protected function resourceName(): string
    {
        return 'device';
    }
}
