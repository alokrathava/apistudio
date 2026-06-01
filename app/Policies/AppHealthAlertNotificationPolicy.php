<?php

namespace App\Policies;

use App\Models\AppHealthAlertNotification;
use App\Models\User;
use App\Policies\Concerns\HasAdminPolicy;

class AppHealthAlertNotificationPolicy
{
    use HasAdminPolicy;

    protected function resourceName(): string
    {
        return 'app_health_alert_notification';
    }

    public function create(User $user): bool
    {
        return false;
    }

    public function update(User $user, AppHealthAlertNotification $model): bool
    {
        return false;
    }

    public function delete(User $user, AppHealthAlertNotification $model): bool
    {
        return $user->can('force_delete:app_health_alert_notification');
    }
}
