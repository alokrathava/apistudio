<?php

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void {}

    public function boot(): void
    {
        $this->configureRateLimiting();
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
