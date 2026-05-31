<?php

namespace App\Models;

use App\Enums\AppUserMembershipStatus;
use App\Enums\AppUserRole;
use Database\Factories\AppUserMembershipFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['studio_app_id', 'user_id', 'role', 'status', 'permissions', 'joined_at', 'last_active_at'])]
class AppUserMembership extends Model
{
    /** @use HasFactory<AppUserMembershipFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'role' => AppUserRole::class,
            'status' => AppUserMembershipStatus::class,
            'permissions' => 'array',
            'joined_at' => 'datetime',
            'last_active_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<StudioApp, $this> */
    public function studioApp(): BelongsTo
    {
        return $this->belongsTo(StudioApp::class);
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function isActive(): bool
    {
        return $this->status === AppUserMembershipStatus::Active;
    }

    public function isInvited(): bool
    {
        return $this->status === AppUserMembershipStatus::Invited;
    }

    public function isSuspended(): bool
    {
        return $this->status === AppUserMembershipStatus::Suspended;
    }

    public function isRemoved(): bool
    {
        return $this->status === AppUserMembershipStatus::Removed;
    }
}
