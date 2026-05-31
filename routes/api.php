<?php

use App\Http\Controllers\Api\AppAuthController;
use App\Http\Controllers\Api\AppConfigController;
use App\Http\Controllers\Api\DeviceController;
use App\Http\Controllers\Api\DynamicEntityController;
use App\Http\Controllers\Api\MediaCollectionController;
use App\Http\Controllers\Api\MediaController;
use Illuminate\Support\Facades\Route;

// Status endpoint: resolve app but do NOT enforce active status,
// so clients can read maintenance info even when the app is in maintenance mode.
Route::prefix('{app}')->middleware(['studio-app.resolve', 'api.log', 'throttle:api.public'])->group(function (): void {
    Route::get('status', [AppConfigController::class, 'status'])->name('api.app.status');
});

Route::prefix('{app}')->middleware(['studio-app.resolve', 'studio-app.active', 'api.log'])->group(function (): void {
    Route::prefix('auth')->group(function (): void {
        Route::post('register', [AppAuthController::class, 'register'])
            ->middleware('throttle:api.register')
            ->name('api.app.auth.register');

        Route::post('login', [AppAuthController::class, 'login'])
            ->middleware('throttle:api.auth')
            ->name('api.app.auth.login');

        Route::middleware(['auth:sanctum', 'studio-app.member'])->group(function (): void {
            Route::post('logout', [AppAuthController::class, 'logout'])->name('api.app.auth.logout');
            Route::get('me', [AppAuthController::class, 'me'])->name('api.app.auth.me');
        });
    });

    Route::get('settings', [AppConfigController::class, 'settings'])
        ->middleware('throttle:api.public')
        ->name('api.app.settings');

    Route::get('feature-flags', [AppConfigController::class, 'featureFlags'])
        ->middleware('throttle:api.public')
        ->name('api.app.feature-flags');

    // Media collection listing — auth required for private visibility enforcement done inside controller
    Route::middleware(['auth:sanctum', 'studio-app.member'])->group(function (): void {
        Route::get('media-collections', [MediaCollectionController::class, 'index'])->name('api.app.media-collections.index');
        Route::get('media-collections/{mediaCollection}', [MediaCollectionController::class, 'show'])->name('api.app.media-collections.show');
    });

    // Media write routes — always require auth + membership
    Route::middleware(['auth:sanctum', 'studio-app.member'])->group(function (): void {
        Route::post('media', [MediaController::class, 'store'])
            ->middleware('throttle:api.upload')
            ->name('api.app.media.store');

        Route::get('media', [MediaController::class, 'index'])->name('api.app.media.index');
        Route::patch('media/{media}', [MediaController::class, 'update'])->name('api.app.media.update');
        Route::delete('media/{media}', [MediaController::class, 'destroy'])->name('api.app.media.destroy');
    });

    // Media read/download — public media accessible without auth; auth resolved inside controller for private/internal
    Route::get('media/{media}', [MediaController::class, 'show'])
        ->middleware('throttle:api.public')
        ->name('api.app.media.show');

    Route::get('media/{media}/download', [MediaController::class, 'download'])
        ->middleware('throttle:api.public')
        ->name('api.app.media.download');

    // Device endpoints — auth + active membership required
    Route::middleware(['auth:sanctum', 'studio-app.member'])->group(function (): void {
        Route::post('devices/register', [DeviceController::class, 'register'])
            ->middleware('throttle:api.write')
            ->name('api.app.devices.register');

        Route::post('devices/check-in', [DeviceController::class, 'checkIn'])
            ->middleware('throttle:api.write')
            ->name('api.app.devices.check-in');

        Route::get('devices/me', [DeviceController::class, 'me'])->name('api.app.devices.me');
        Route::patch('devices/me', [DeviceController::class, 'updateMe'])->name('api.app.devices.me.update');
    });

    // Dynamic entity metadata endpoints — public or auth-gated inside controller
    Route::get('entities', [DynamicEntityController::class, 'listEntities'])
        ->middleware('throttle:api.public')
        ->name('api.app.entities.index');

    Route::get('entities/{entity}/schema', [DynamicEntityController::class, 'schema'])
        ->middleware('throttle:api.public')
        ->name('api.app.entities.schema');

    Route::get('entities/{entity}', [DynamicEntityController::class, 'index'])
        ->middleware('throttle:api.public')
        ->name('api.app.entities.records.index');

    Route::get('entities/{entity}/{record}', [DynamicEntityController::class, 'show'])
        ->middleware('throttle:api.public')
        ->name('api.app.entities.records.show');

    // Dynamic entity write endpoints — auth + active membership required
    Route::middleware(['auth:sanctum', 'studio-app.member'])->group(function (): void {
        Route::post('entities/{entity}', [DynamicEntityController::class, 'store'])
            ->middleware('throttle:api.write')
            ->name('api.app.entities.records.store');

        Route::patch('entities/{entity}/{record}', [DynamicEntityController::class, 'update'])
            ->middleware('throttle:api.write')
            ->name('api.app.entities.records.update');

        Route::delete('entities/{entity}/{record}', [DynamicEntityController::class, 'destroy'])
            ->middleware('throttle:api.write')
            ->name('api.app.entities.records.destroy');
    });
});
