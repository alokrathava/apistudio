<?php

namespace App\Models;

use App\Enums\ClientAccountStatus;
use Database\Factories\ClientAccountFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable([
    'name', 'slug', 'legal_name', 'status',
    'contact_name', 'contact_email', 'contact_phone',
    'website_url', 'country', 'timezone',
    'billing_email', 'support_email', 'metadata',
    'onboarded_at', 'suspended_at', 'archived_at',
])]
class ClientAccount extends Model
{
    /** @use HasFactory<ClientAccountFactory> */
    use HasFactory, HasUuids, SoftDeletes;

    /**
     * @return array<int, string>
     */
    public function uniqueIds(): array
    {
        return ['uuid'];
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => ClientAccountStatus::class,
            'metadata' => 'array',
            'onboarded_at' => 'datetime',
            'suspended_at' => 'datetime',
            'archived_at' => 'datetime',
        ];
    }

    /** @return HasMany<StudioApp, $this> */
    public function studioApps(): HasMany
    {
        return $this->hasMany(StudioApp::class);
    }

    /** @return HasMany<ClientUserMembership, $this> */
    public function clientUserMemberships(): HasMany
    {
        return $this->hasMany(ClientUserMembership::class);
    }

    /** @return HasMany<ClientSubscription, $this> */
    public function clientSubscriptions(): HasMany
    {
        return $this->hasMany(ClientSubscription::class);
    }

    /** @return HasMany<ClientDomain, $this> */
    public function clientDomains(): HasMany
    {
        return $this->hasMany(ClientDomain::class);
    }

    /** @return HasMany<ClientSmtpConfig, $this> */
    public function clientSmtpConfigs(): HasMany
    {
        return $this->hasMany(ClientSmtpConfig::class);
    }

    public function isActive(): bool
    {
        return $this->status === ClientAccountStatus::Active;
    }

    public function isTrial(): bool
    {
        return $this->status === ClientAccountStatus::Trial;
    }

    public function isSuspended(): bool
    {
        return $this->status === ClientAccountStatus::Suspended;
    }

    public function isArchived(): bool
    {
        return $this->status === ClientAccountStatus::Archived;
    }
}
