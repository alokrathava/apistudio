<?php

namespace App\Policies;

use App\Policies\Concerns\HasAdminPolicy;

class DynamicFieldPolicy
{
    use HasAdminPolicy;

    protected function resourceName(): string
    {
        return 'dynamic_field';
    }
}
