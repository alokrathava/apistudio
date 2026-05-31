<?php

namespace App\Policies;

use App\Policies\Concerns\HasAdminPolicy;

class AppSettingPolicy
{
    use HasAdminPolicy;

    protected function resourceName(): string
    {
        return 'app_setting';
    }
}
