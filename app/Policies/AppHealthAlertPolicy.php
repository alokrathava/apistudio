<?php

namespace App\Policies;

use App\Models\AppHealthAlert;
use App\Models\User;
use App\Policies\Concerns\HasAdminPolicy;

class AppHealthAlertPolicy
{
    use HasAdminPolicy;

    protected function resourceName(): string
    {
        return 'app_health_alert';
    }

    public function create(User $user): bool
    {
        return false;
    }

    public function delete(User $user, AppHealthAlert $model): bool
    {
        return $user->can('force_delete:app_health_alert');
    }
}
