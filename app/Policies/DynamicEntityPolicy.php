<?php

namespace App\Policies;

use App\Policies\Concerns\HasAdminPolicy;

class DynamicEntityPolicy
{
    use HasAdminPolicy;

    protected function resourceName(): string
    {
        return 'dynamic_entity';
    }
}
