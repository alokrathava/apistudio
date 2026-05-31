<?php

namespace App\Policies;

use App\Models\User;
use App\Policies\Concerns\HasAdminPolicy;
use Illuminate\Database\Eloquent\Model;

class ApiRequestLogPolicy
{
    use HasAdminPolicy;

    protected function resourceName(): string
    {
        return 'api_request_log';
    }

    /** Logs are immutable — no one may create them via admin UI. */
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
