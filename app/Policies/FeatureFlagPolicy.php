<?php

namespace App\Policies;

use App\Policies\Concerns\HasAdminPolicy;

class FeatureFlagPolicy
{
    use HasAdminPolicy;

    protected function resourceName(): string
    {
        return 'feature_flag';
    }
}
