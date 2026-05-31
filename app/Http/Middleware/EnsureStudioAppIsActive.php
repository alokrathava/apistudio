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
            return response()->json([
                'success' => false,
                'message' => 'App not found.',
            ], Response::HTTP_NOT_FOUND);
        }

        if (! $studioApp->is_enabled) {
            return response()->json([
                'success' => false,
                'message' => 'This app is currently disabled.',
                'code' => 'APP_DISABLED',
            ], Response::HTTP_FORBIDDEN);
        }

        return match ($studioApp->status) {
            StudioAppStatus::Active => $next($request),
            StudioAppStatus::Maintenance => response()->json([
                'success' => false,
                'message' => 'This app is currently under maintenance.',
                'code' => 'APP_MAINTENANCE',
            ], Response::HTTP_SERVICE_UNAVAILABLE),
            StudioAppStatus::Inactive => response()->json([
                'success' => false,
                'message' => 'This app is not currently active.',
                'code' => 'APP_INACTIVE',
            ], Response::HTTP_FORBIDDEN),
            StudioAppStatus::Archived => response()->json([
                'success' => false,
                'message' => 'This app has been archived.',
                'code' => 'APP_ARCHIVED',
            ], Response::HTTP_GONE),
        };
    }
}
