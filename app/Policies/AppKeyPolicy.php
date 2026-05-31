<?php

namespace App\Policies;

use App\Models\User;
use App\Policies\Concerns\HasAdminPolicy;
use Illuminate\Database\Eloquent\Model;

class AppKeyPolicy
{
    use HasAdminPolicy;

    protected function resourceName(): string
    {
        return 'app_key';
    }

    /** AppKeys can never be deleted via admin UI — only rotated. */
    public function delete(User $user, Model $model): bool
    {
        return false;
    }

    public function forceDelete(User $user, Model $model): bool
    {
        return false;
    }
}
