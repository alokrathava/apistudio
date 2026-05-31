<?php

namespace App\Policies;

use App\Models\User;
use App\Policies\Concerns\HasAdminPolicy;
use Illuminate\Database\Eloquent\Model;

class DeviceCheckInPolicy
{
    use HasAdminPolicy;

    protected function resourceName(): string
    {
        return 'device_check_in';
    }

    /** Check-ins are immutable records — no admin UI writes. */
    public function create(User $user): bool
    {
        return false;
    }

    public function update(User $user, Model $model): bool
    {
        return false;
    }

    public function delete(User $user, Model $model): bool
    {
        return false;
    }

    public function restore(User $user, Model $model): bool
    {
        return false;
    }

    public function forceDelete(User $user, Model $model): bool
    {
        return false;
    }
}
