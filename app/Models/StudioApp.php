<?php

namespace App\Models;

use App\Enums\StudioAppStatus;
use Database\Factories\StudioAppFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable(['client_account_id', 'name', 'slug', 'description', 'api_namespace', 'status', 'is_enabled', 'metadata'])]
class StudioApp extends Model
{
    /** @use HasFactory<StudioAppFactory> */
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
            'status' => StudioAppStatus::class,
            'is_enabled' => 'boolean',
            'metadata' => 'array',
        ];
    }

    /** @return BelongsTo<ClientAccount, $this> */
    public function clientAccount(): BelongsTo
    {
        return $this->belongsTo(ClientAccount::class);
    }

    /** @return HasMany<AppModule, $this> */
    public function appModules(): HasMany
    {
        return $this->hasMany(AppModule::class);
    }

    /** @return HasMany<AppSetting, $this> */
    public function appSettings(): HasMany
    {
        return $this->hasMany(AppSetting::class);
    }

    /** @return HasMany<FeatureFlag, $this> */
    public function featureFlags(): HasMany
    {
        return $this->hasMany(FeatureFlag::class);
    }

    /** @return HasMany<AppSetting, $this> */
    public function publicSettings(): HasMany
    {
        return $this->hasMany(AppSetting::class)->where('is_public', true);
    }

    /** @return HasMany<FeatureFlag, $this> */
    public function publicFeatureFlags(): HasMany
    {
        return $this->hasMany(FeatureFlag::class)->where('is_public', true);
    }

    /** @return HasMany<AppKey, $this> */
    public function appKeys(): HasMany
    {
        return $this->hasMany(AppKey::class);
    }

    /** @return HasMany<AppUserMembership, $this> */
    public function appUserMemberships(): HasMany
    {
        return $this->hasMany(AppUserMembership::class);
    }

    /** @return HasMany<ApiRequestLog, $this> */
    public function apiRequestLogs(): HasMany
    {
        return $this->hasMany(ApiRequestLog::class);
    }

    /** @return HasMany<MediaCollection, $this> */
    public function mediaCollections(): HasMany
    {
        return $this->hasMany(MediaCollection::class);
    }

    /** @return HasMany<MediaItem, $this> */
    public function mediaItems(): HasMany
    {
        return $this->hasMany(MediaItem::class);
    }

    /** @return HasMany<DeviceType, $this> */
    public function deviceTypes(): HasMany
    {
        return $this->hasMany(DeviceType::class);
    }

    /** @return HasMany<Device, $this> */
    public function devices(): HasMany
    {
        return $this->hasMany(Device::class);
    }

    /** @return HasMany<DeviceCheckIn, $this> */
    public function deviceCheckIns(): HasMany
    {
        return $this->hasMany(DeviceCheckIn::class);
    }

    /** @return HasMany<DynamicEntity, $this> */
    public function dynamicEntities(): HasMany
    {
        return $this->hasMany(DynamicEntity::class);
    }

    /** @return HasMany<DynamicRecord, $this> */
    public function dynamicRecords(): HasMany
    {
        return $this->hasMany(DynamicRecord::class);
    }

    /** @return HasMany<AppHealthAlert, $this> */
    public function appHealthAlerts(): HasMany
    {
        return $this->hasMany(AppHealthAlert::class);
    }

    /** @return HasMany<AppHealthAlertNotification, $this> */
    public function appHealthAlertNotifications(): HasMany
    {
        return $this->hasMany(AppHealthAlertNotification::class);
    }

    /** @return BelongsToMany<User, $this> */
    public function users(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'app_user_memberships')
            ->withPivot(['role', 'status', 'permissions', 'joined_at', 'last_active_at'])
            ->withTimestamps();
    }
}
