<?php

namespace App\Models;

use App\Enums\ClientUserMembershipStatus;
use App\Enums\ClientUserRole;
use Database\Factories\ClientUserMembershipFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'client_account_id', 'user_id', 'role', 'status',
    'permissions', 'joined_at', 'last_active_at',
])]
class ClientUserMembership extends Model
{
    /** @use HasFactory<ClientUserMembershipFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'role' => ClientUserRole::class,
            'status' => ClientUserMembershipStatus::class,
            'permissions' => 'array',
            'joined_at' => 'datetime',
            'last_active_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<ClientAccount, $this> */
    public function clientAccount(): BelongsTo
    {
        return $this->belongsTo(ClientAccount::class);
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function isActive(): bool
    {
        return $this->status === ClientUserMembershipStatus::Active;
    }

    public function isInvited(): bool
    {
        return $this->status === ClientUserMembershipStatus::Invited;
    }

    public function isSuspended(): bool
    {
        return $this->status === ClientUserMembershipStatus::Suspended;
    }

    public function isRemoved(): bool
    {
        return $this->status === ClientUserMembershipStatus::Removed;
    }
}
