<?php

use App\Http\Controllers\Api\AppAuthController;
use Illuminate\Support\Facades\Route;

Route::prefix('{app}')->middleware(['studio-app.resolve', 'studio-app.active'])->group(function (): void {
    Route::prefix('auth')->group(function (): void {
        Route::post('register', [AppAuthController::class, 'register'])->name('api.app.auth.register');
        Route::post('login', [AppAuthController::class, 'login'])->name('api.app.auth.login');

        Route::middleware(['auth:sanctum', 'studio-app.member'])->group(function (): void {
            Route::post('logout', [AppAuthController::class, 'logout'])->name('api.app.auth.logout');
            Route::get('me', [AppAuthController::class, 'me'])->name('api.app.auth.me');
        });
    });
});
