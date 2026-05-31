<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

#[Fillable(['name', 'email', 'password'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasApiTokens, HasFactory, Notifiable;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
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

    /** @return HasMany<MediaItem, $this> */
    public function uploadedMediaItems(): HasMany
    {
        return $this->hasMany(MediaItem::class, 'uploaded_by_user_id');
    }

    /** @return HasMany<Device, $this> */
    public function registeredDevices(): HasMany
    {
        return $this->hasMany(Device::class, 'registered_by_user_id');
    }

    /** @return HasMany<DeviceCheckIn, $this> */
    public function deviceCheckIns(): HasMany
    {
        return $this->hasMany(DeviceCheckIn::class);
    }

    /** @return HasMany<DynamicRecord, $this> */
    public function createdDynamicRecords(): HasMany
    {
        return $this->hasMany(DynamicRecord::class, 'created_by_user_id');
    }

    /** @return HasMany<DynamicRecord, $this> */
    public function updatedDynamicRecords(): HasMany
    {
        return $this->hasMany(DynamicRecord::class, 'updated_by_user_id');
    }

    /** @return BelongsToMany<StudioApp, $this> */
    public function studioApps(): BelongsToMany
    {
        return $this->belongsToMany(StudioApp::class, 'app_user_memberships')
            ->withPivot(['role', 'status', 'permissions', 'joined_at', 'last_active_at'])
            ->withTimestamps();
    }
}
