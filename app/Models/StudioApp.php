<?php

namespace App\Models;

use App\Enums\StudioAppStatus;
use Database\Factories\StudioAppFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable(['name', 'slug', 'description', 'api_namespace', 'status', 'is_enabled', 'metadata'])]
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

    /** @return BelongsToMany<User, $this> */
    public function users(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'app_user_memberships')
            ->withPivot(['role', 'status', 'permissions', 'joined_at', 'last_active_at'])
            ->withTimestamps();
    }
}
