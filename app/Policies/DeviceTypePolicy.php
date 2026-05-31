<?php

namespace App\Policies;

use App\Policies\Concerns\HasAdminPolicy;

class DeviceTypePolicy
{
    use HasAdminPolicy;

    protected function resourceName(): string
    {
        return 'device_type';
    }
}
