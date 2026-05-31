<?php

namespace App\Policies;

use App\Policies\Concerns\HasAdminPolicy;

class StudioAppPolicy
{
    use HasAdminPolicy;

    protected function resourceName(): string
    {
        return 'studio_app';
    }
}
