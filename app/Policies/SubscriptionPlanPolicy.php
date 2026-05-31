<?php

namespace App\Policies;

use App\Policies\Concerns\HasAdminPolicy;

class SubscriptionPlanPolicy
{
    use HasAdminPolicy;

    protected function resourceName(): string
    {
        return 'subscription_plan';
    }
}
