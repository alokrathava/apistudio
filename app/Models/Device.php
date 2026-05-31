<?php

namespace App\Models;

use App\Enums\DeviceStatus;
use App\Enums\DeviceTrustLevel;
use Database\Factories\DeviceFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable([
    'studio_app_id', 'device_type_id', 'registered_by_user_id',
    'external_id', 'name', 'platform', 'os_version', 'app_version',
    'model', 'manufacturer', 'status', 'trust_level',
    'last_seen_at', 'last_ip_address', 'metadata', 'capabilities',
    'registered_at', 'revoked_at',
])]
class Device extends Model
{
    /** @use HasFactory<DeviceFactory> */
    use HasFactory, HasUuids, SoftDeletes;

    /**
     * The columns considered as UUIDs.
     *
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
            'status' => DeviceStatus::class,
            'trust_level' => DeviceTrustLevel::class,
            'metadata' => 'array',
            'capabilities' => 'array',
            'last_seen_at' => 'datetime',
            'registered_at' => 'datetime',
            'revoked_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<StudioApp, $this> */
    public function studioApp(): BelongsTo
    {
        return $this->belongsTo(StudioApp::class);
    }

    /** @return BelongsTo<DeviceType, $this> */
    public function deviceType(): BelongsTo
    {
        return $this->belongsTo(DeviceType::class);
    }

    /** @return BelongsTo<User, $this> */
    public function registeredBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'registered_by_user_id');
    }

    /** @return HasMany<DeviceCheckIn, $this> */
    public function deviceCheckIns(): HasMany
    {
        return $this->hasMany(DeviceCheckIn::class);
    }

    public function isActive(): bool
    {
        return $this->status === DeviceStatus::Active;
    }

    public function isPending(): bool
    {
        return $this->status === DeviceStatus::Pending;
    }

    public function isSuspended(): bool
    {
        return $this->status === DeviceStatus::Suspended;
    }

    public function isRevoked(): bool
    {
        return $this->status === DeviceStatus::Revoked;
    }

    public function isTrusted(): bool
    {
        return $this->trust_level === DeviceTrustLevel::Trusted;
    }

    public function isBlocked(): bool
    {
        return $this->trust_level === DeviceTrustLevel::Blocked;
    }

    public function markSeen(?string $ipAddress = null): void
    {
        $this->last_seen_at = now();

        if ($ipAddress !== null) {
            $this->last_ip_address = $ipAddress;
        }

        $this->save();
    }

    public function revoke(): void
    {
        $this->status = DeviceStatus::Revoked;
        $this->revoked_at = now();
        $this->save();
    }
}
