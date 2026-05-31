<?php

namespace App\Http\Middleware;

use App\Enums\AppUserMembershipStatus;
use App\Models\AppUserMembership;
use App\Models\StudioApp;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserBelongsToStudioApp
{
    public function handle(Request $request, Closure $next): Response
    {
        /** @var StudioApp|null $studioApp */
        $studioApp = $request->attributes->get('studio_app');

        if (! $studioApp) {
            return response()->json(['message' => 'App not found.'], Response::HTTP_NOT_FOUND);
        }

        $user = $request->user();

        if (! $user) {
            return response()->json(['message' => 'Unauthenticated.'], Response::HTTP_UNAUTHORIZED);
        }

        $membership = AppUserMembership::where('studio_app_id', $studioApp->id)
            ->where('user_id', $user->id)
            ->first();

        if (! $membership || $membership->status !== AppUserMembershipStatus::Active) {
            return response()->json(['message' => 'You do not have access to this app.'], Response::HTTP_FORBIDDEN);
        }

        $request->attributes->set('app_membership', $membership);

        return $next($request);
    }
}
