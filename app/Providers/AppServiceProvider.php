<?php

namespace App\Providers;

use App\Models\ApiRequestLog;
use App\Models\AppKey;
use App\Models\AppModule;
use App\Models\AppSetting;
use App\Models\AppUserMembership;
use App\Models\ClientAccount;
use App\Models\ClientDomain;
use App\Models\ClientSmtpConfig;
use App\Models\ClientSubscription;
use App\Models\ClientUserMembership;
use App\Models\Device;
use App\Models\DeviceCheckIn;
use App\Models\DeviceType;
use App\Models\DynamicEntity;
use App\Models\DynamicField;
use App\Models\DynamicRecord;
use App\Models\FeatureFlag;
use App\Models\MediaCollection;
use App\Models\MediaItem;
use App\Models\StudioApp;
use App\Models\SubscriptionPlan;
use App\Models\User;
use App\Policies\ApiRequestLogPolicy;
use App\Policies\AppKeyPolicy;
use App\Policies\AppModulePolicy;
use App\Policies\AppSettingPolicy;
use App\Policies\AppUserMembershipPolicy;
use App\Policies\ClientAccountPolicy;
use App\Policies\ClientDomainPolicy;
use App\Policies\ClientSmtpConfigPolicy;
use App\Policies\ClientSubscriptionPolicy;
use App\Policies\ClientUserMembershipPolicy;
use App\Policies\DeviceCheckInPolicy;
use App\Policies\DevicePolicy;
use App\Policies\DeviceTypePolicy;
use App\Policies\DynamicEntityPolicy;
use App\Policies\DynamicFieldPolicy;
use App\Policies\DynamicRecordPolicy;
use App\Policies\FeatureFlagPolicy;
use App\Policies\MediaCollectionPolicy;
use App\Policies\MediaItemPolicy;
use App\Policies\StudioAppPolicy;
use App\Policies\SubscriptionPlanPolicy;
use App\Policies\UserPolicy;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void {}

    public function boot(): void
    {
        $this->configureRateLimiting();
        $this->configureGate();
        $this->registerPolicies();
    }

    private function configureGate(): void
    {
        Gate::before(function (User $user, string $ability): ?bool {
            if ($user->hasRole('super_admin')) {
                return true;
            }

            return null;
        });
    }

    private function registerPolicies(): void
    {
        Gate::policy(StudioApp::class, StudioAppPolicy::class);
        Gate::policy(AppModule::class, AppModulePolicy::class);
        Gate::policy(AppKey::class, AppKeyPolicy::class);
        Gate::policy(User::class, UserPolicy::class);
        Gate::policy(AppUserMembership::class, AppUserMembershipPolicy::class);
        Gate::policy(AppSetting::class, AppSettingPolicy::class);
        Gate::policy(FeatureFlag::class, FeatureFlagPolicy::class);
        Gate::policy(ApiRequestLog::class, ApiRequestLogPolicy::class);
        Gate::policy(MediaCollection::class, MediaCollectionPolicy::class);
        Gate::policy(MediaItem::class, MediaItemPolicy::class);
        Gate::policy(DeviceType::class, DeviceTypePolicy::class);
        Gate::policy(Device::class, DevicePolicy::class);
        Gate::policy(DeviceCheckIn::class, DeviceCheckInPolicy::class);
        Gate::policy(DynamicEntity::class, DynamicEntityPolicy::class);
        Gate::policy(DynamicField::class, DynamicFieldPolicy::class);
        Gate::policy(DynamicRecord::class, DynamicRecordPolicy::class);
        Gate::policy(ClientAccount::class, ClientAccountPolicy::class);
        Gate::policy(ClientUserMembership::class, ClientUserMembershipPolicy::class);
        Gate::policy(SubscriptionPlan::class, SubscriptionPlanPolicy::class);
        Gate::policy(ClientSubscription::class, ClientSubscriptionPolicy::class);
        Gate::policy(ClientDomain::class, ClientDomainPolicy::class);
        Gate::policy(ClientSmtpConfig::class, ClientSmtpConfigPolicy::class);
    }

    private function configureRateLimiting(): void
    {
        // Auth endpoints — strict to slow brute-force
        RateLimiter::for('api.auth', function (Request $request): Limit {
            return Limit::perMinute(10)->by($request->ip());
        });

        // Registration — stricter, one flow per IP
        RateLimiter::for('api.register', function (Request $request): Limit {
            return Limit::perMinute(5)->by($request->ip());
        });

        // Public read endpoints (status, settings, feature-flags, public entities/media)
        RateLimiter::for('api.public', function (Request $request): Limit {
            return Limit::perMinute(60)->by($request->ip());
        });

        // Media upload — file uploads are expensive
        RateLimiter::for('api.upload', function (Request $request): Limit {
            $key = $request->user()?->id ?? $request->ip();

            return Limit::perMinute(10)->by($key);
        });

        // General write endpoints (device check-in, dynamic writes)
        RateLimiter::for('api.write', function (Request $request): Limit {
            $key = $request->user()?->id ?? $request->ip();

            return Limit::perMinute(30)->by($key);
        });
    }
}
