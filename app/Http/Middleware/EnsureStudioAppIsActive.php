<?php

namespace App\Http\Middleware;

use App\Enums\StudioAppStatus;
use App\Models\StudioApp;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureStudioAppIsActive
{
    public function handle(Request $request, Closure $next): Response
    {
        /** @var StudioApp|null $studioApp */
        $studioApp = $request->attributes->get('studio_app');

        if (! $studioApp) {
            return response()->json(['message' => 'App not found.'], Response::HTTP_NOT_FOUND);
        }

        if (! $studioApp->is_enabled) {
            return response()->json(['message' => 'This app is currently disabled.'], Response::HTTP_FORBIDDEN);
        }

        if ($studioApp->status !== StudioAppStatus::Active) {
            return response()->json(['message' => 'This app is not available.'], Response::HTTP_FORBIDDEN);
        }

        return $next($request);
    }
}
