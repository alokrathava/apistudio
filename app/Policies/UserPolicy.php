<?php

namespace App\Policies;

use App\Models\User;
use App\Policies\Concerns\HasAdminPolicy;
use Illuminate\Database\Eloquent\Model;

class UserPolicy
{
    use HasAdminPolicy;

    protected function resourceName(): string
    {
        return 'user';
    }

    /**
     * Prevent any admin from deleting themselves to avoid lockout.
     */
    public function delete(User $user, Model $model): bool
    {
        if ($user->id === $model->id) {
            return false;
        }

        return $user->can("delete:{$this->resourceName()}");
    }

    public function forceDelete(User $user, Model $model): bool
    {
        if ($user->id === $model->id) {
            return false;
        }

        return $user->can("force_delete:{$this->resourceName()}");
    }
}
