<?php

namespace App\Http\Controllers\Api;

use App\Enums\AppUserMembershipStatus;
use App\Http\Controllers\Controller;
use App\Http\Resources\Api\AppUserMembershipResource;
use App\Http\Resources\Api\StudioAppResource;
use App\Http\Resources\Api\UserResource;
use App\Models\AppUserMembership;
use App\Models\StudioApp;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\Response;

class AppAuthController extends Controller
{
    public function register(Request $request): JsonResponse
    {
        /** @var StudioApp $studioApp */
        $studioApp = $request->attributes->get('studio_app');

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        $user = User::create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'password' => $validated['password'],
        ]);

        $membership = AppUserMembership::create([
            'studio_app_id' => $studioApp->id,
            'user_id' => $user->id,
            'role' => 'viewer',
            'status' => AppUserMembershipStatus::Active,
            'joined_at' => now(),
        ]);

        $token = $user->createToken($studioApp->api_namespace)->plainTextToken;

        return response()->json([
            'user' => new UserResource($user),
            'app' => new StudioAppResource($studioApp),
            'membership' => new AppUserMembershipResource($membership),
            'token' => $token,
        ], Response::HTTP_CREATED);
    }

    public function login(Request $request): JsonResponse
    {
        /** @var StudioApp $studioApp */
        $studioApp = $request->attributes->get('studio_app');

        $validated = $request->validate([
            'email' => ['required', 'string', 'email'],
            'password' => ['required', 'string'],
        ]);

        $user = User::where('email', $validated['email'])->first();

        if (! $user || ! Hash::check($validated['password'], $user->password)) {
            throw ValidationException::withMessages([
                'email' => ['The provided credentials are incorrect.'],
            ]);
        }

        $membership = AppUserMembership::where('studio_app_id', $studioApp->id)
            ->where('user_id', $user->id)
            ->first();

        if (! $membership) {
            return response()->json(['message' => 'You do not have access to this app.'], Response::HTTP_FORBIDDEN);
        }

        if ($membership->status !== AppUserMembershipStatus::Active) {
            return response()->json(['message' => 'Your membership is not active.'], Response::HTTP_FORBIDDEN);
        }

        $token = $user->createToken($studioApp->api_namespace)->plainTextToken;

        return response()->json([
            'user' => new UserResource($user),
            'app' => new StudioAppResource($studioApp),
            'membership' => new AppUserMembershipResource($membership),
            'token' => $token,
        ]);
    }

    public function logout(Request $request): JsonResponse
    {
        $request->user()->currentAccessToken()->delete();

        return response()->json(['message' => 'Logged out successfully.']);
    }

    public function me(Request $request): JsonResponse
    {
        /** @var StudioApp $studioApp */
        $studioApp = $request->attributes->get('studio_app');
        $user = $request->user();

        /** @var AppUserMembership $membership */
        $membership = $request->attributes->get('app_membership');

        return response()->json([
            'user' => new UserResource($user),
            'app' => new StudioAppResource($studioApp),
            'membership' => new AppUserMembershipResource($membership),
        ]);
    }
}
