<?php

use App\Http\Controllers\Api\AppAuthController;
use App\Http\Controllers\Api\AppConfigController;
use Illuminate\Support\Facades\Route;

// Status endpoint: resolve app but do NOT enforce active status,
// so clients can read maintenance info even when the app is in maintenance mode.
Route::prefix('{app}')->middleware(['studio-app.resolve'])->group(function (): void {
    Route::get('status', [AppConfigController::class, 'status'])->name('api.app.status');
});

Route::prefix('{app}')->middleware(['studio-app.resolve', 'studio-app.active'])->group(function (): void {
    Route::prefix('auth')->group(function (): void {
        Route::post('register', [AppAuthController::class, 'register'])->name('api.app.auth.register');
        Route::post('login', [AppAuthController::class, 'login'])->name('api.app.auth.login');

        Route::middleware(['auth:sanctum', 'studio-app.member'])->group(function (): void {
            Route::post('logout', [AppAuthController::class, 'logout'])->name('api.app.auth.logout');
            Route::get('me', [AppAuthController::class, 'me'])->name('api.app.auth.me');
        });
    });

    Route::get('settings', [AppConfigController::class, 'settings'])->name('api.app.settings');
    Route::get('feature-flags', [AppConfigController::class, 'featureFlags'])->name('api.app.feature-flags');
});
