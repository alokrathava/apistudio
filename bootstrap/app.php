<?php

use App\Http\Middleware\EnsureStudioAppIsActive;
use App\Http\Middleware\EnsureUserBelongsToStudioApp;
use App\Http\Middleware\LogApiRequest;
use App\Http\Middleware\ResolveStudioApp;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias([
            'studio-app.resolve' => ResolveStudioApp::class,
            'studio-app.active' => EnsureStudioAppIsActive::class,
            'studio-app.member' => EnsureUserBelongsToStudioApp::class,
            'api.log' => LogApiRequest::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*'),
        );
    })->create();
