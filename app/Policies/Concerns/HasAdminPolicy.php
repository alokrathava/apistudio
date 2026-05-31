<?php

namespace App\Policies\Concerns;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;

/**
 * Provides standard Filament/Laravel policy methods backed by Spatie permissions.
 * Each policy class must implement resourceName() to define the permission resource slug.
 * super_admin bypasses all checks via Gate::before in AppServiceProvider.
 */
trait HasAdminPolicy
{
    abstract protected function resourceName(): string;

    public function viewAny(User $user): bool
    {
        return $user->can("view_any:{$this->resourceName()}");
    }

    public function view(User $user, Model $model): bool
    {
        return $user->can("view:{$this->resourceName()}");
    }

    public function create(User $user): bool
    {
        return $user->can("create:{$this->resourceName()}");
    }

    public function update(User $user, Model $model): bool
    {
        return $user->can("update:{$this->resourceName()}");
    }

    public function delete(User $user, Model $model): bool
    {
        return $user->can("delete:{$this->resourceName()}");
    }

    public function restore(User $user, Model $model): bool
    {
        return $user->can("restore:{$this->resourceName()}");
    }

    public function forceDelete(User $user, Model $model): bool
    {
        return $user->can("force_delete:{$this->resourceName()}");
    }
}
