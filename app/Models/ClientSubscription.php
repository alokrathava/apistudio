<?php

namespace App\Models;

use App\Enums\ClientSubscriptionStatus;
use Database\Factories\ClientSubscriptionFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'client_account_id', 'subscription_plan_id', 'status',
    'starts_at', 'trial_ends_at',
    'current_period_starts_at', 'current_period_ends_at',
    'ends_at', 'cancelled_at', 'metadata',
])]
class ClientSubscription extends Model
{
    /** @use HasFactory<ClientSubscriptionFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => ClientSubscriptionStatus::class,
            'metadata' => 'array',
            'starts_at' => 'datetime',
            'trial_ends_at' => 'datetime',
            'current_period_starts_at' => 'datetime',
            'current_period_ends_at' => 'datetime',
            'ends_at' => 'datetime',
            'cancelled_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<ClientAccount, $this> */
    public function clientAccount(): BelongsTo
    {
        return $this->belongsTo(ClientAccount::class);
    }

    /** @return BelongsTo<SubscriptionPlan, $this> */
    public function subscriptionPlan(): BelongsTo
    {
        return $this->belongsTo(SubscriptionPlan::class);
    }

    public function isTrialing(): bool
    {
        return $this->status === ClientSubscriptionStatus::Trialing;
    }

    public function isActive(): bool
    {
        return $this->status === ClientSubscriptionStatus::Active;
    }

    public function isCancelled(): bool
    {
        return $this->status === ClientSubscriptionStatus::Cancelled;
    }

    public function isExpired(): bool
    {
        return $this->status === ClientSubscriptionStatus::Expired;
    }
}
