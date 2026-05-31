<?php

namespace App\Http\Middleware;

use App\Models\StudioApp;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class ResolveStudioApp
{
    public function handle(Request $request, Closure $next): Response
    {
        $namespace = $request->route('app');

        $studioApp = StudioApp::where('api_namespace', $namespace)->first();

        if (! $studioApp) {
            return response()->json([
                'success' => false,
                'message' => 'App not found.',
            ], Response::HTTP_NOT_FOUND);
        }

        $request->attributes->set('studio_app', $studioApp);

        return $next($request);
    }
}
