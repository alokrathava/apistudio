<?php

use App\Enums\AppUserMembershipStatus;
use App\Enums\StudioAppStatus;
use App\Models\AppUserMembership;
use App\Models\StudioApp;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('user can register under active app', function () {
    $app = StudioApp::factory()->create(['api_namespace' => 'my-app']);

    $response = $this->postJson("/api/{$app->api_namespace}/auth/register", [
        'name' => 'Test User',
        'email' => 'test@example.com',
        'password' => 'password123',
        'password_confirmation' => 'password123',
    ]);

    $response->assertCreated()
        ->assertJsonPath('success', true)
        ->assertJsonStructure(['data' => ['user', 'app', 'membership', 'token']]);
});

test('register creates active membership', function () {
    $app = StudioApp::factory()->create();

    $this->postJson("/api/{$app->api_namespace}/auth/register", [
        'name' => 'Test User',
        'email' => 'test@example.com',
        'password' => 'password123',
        'password_confirmation' => 'password123',
    ]);

    $user = User::where('email', 'test@example.com')->first();

    expect($user->appUserMemberships)->toHaveCount(1)
        ->and($user->appUserMemberships->first()->status)->toBe(AppUserMembershipStatus::Active)
        ->and($user->appUserMemberships->first()->studio_app_id)->toBe($app->id);
});

test('register returns sanctum token', function () {
    $app = StudioApp::factory()->create();

    $response = $this->postJson("/api/{$app->api_namespace}/auth/register", [
        'name' => 'Test User',
        'email' => 'test@example.com',
        'password' => 'password123',
        'password_confirmation' => 'password123',
    ]);

    $response->assertCreated();
    expect($response->json('data.token'))->not->toBeNull()->toBeString();
});

test('user can login under app where they are an active member', function () {
    $app = StudioApp::factory()->create();
    $user = User::factory()->create(['password' => bcrypt('password123')]);
    AppUserMembership::factory()->for($app, 'studioApp')->for($user)->create();

    $response = $this->postJson("/api/{$app->api_namespace}/auth/login", [
        'email' => $user->email,
        'password' => 'password123',
    ]);

    $response->assertOk()
        ->assertJsonPath('success', true)
        ->assertJsonStructure(['data' => ['user', 'app', 'membership', 'token']]);
});

test('user cannot login to another app without membership', function () {
    $app = StudioApp::factory()->create();
    $otherApp = StudioApp::factory()->create();
    $user = User::factory()->create(['password' => bcrypt('password123')]);
    AppUserMembership::factory()->for($app, 'studioApp')->for($user)->create();

    $response = $this->postJson("/api/{$otherApp->api_namespace}/auth/login", [
        'email' => $user->email,
        'password' => 'password123',
    ]);

    $response->assertForbidden();
});

test('suspended user cannot login', function () {
    $app = StudioApp::factory()->create();
    $user = User::factory()->create(['password' => bcrypt('password123')]);
    AppUserMembership::factory()->suspended()->for($app, 'studioApp')->for($user)->create();

    $response = $this->postJson("/api/{$app->api_namespace}/auth/login", [
        'email' => $user->email,
        'password' => 'password123',
    ]);

    $response->assertForbidden();
});

test('removed user cannot login', function () {
    $app = StudioApp::factory()->create();
    $user = User::factory()->create(['password' => bcrypt('password123')]);
    AppUserMembership::factory()->removed()->for($app, 'studioApp')->for($user)->create();

    $response = $this->postJson("/api/{$app->api_namespace}/auth/login", [
        'email' => $user->email,
        'password' => 'password123',
    ]);

    $response->assertForbidden();
});

test('disabled app blocks register', function () {
    $app = StudioApp::factory()->disabled()->create();

    $response = $this->postJson("/api/{$app->api_namespace}/auth/register", [
        'name' => 'Test User',
        'email' => 'test@example.com',
        'password' => 'password123',
        'password_confirmation' => 'password123',
    ]);

    $response->assertForbidden()
        ->assertJsonPath('code', 'APP_DISABLED');
});

test('inactive app blocks auth', function () {
    $app = StudioApp::factory()->inactive()->create();

    $response = $this->postJson("/api/{$app->api_namespace}/auth/login", [
        'email' => 'test@example.com',
        'password' => 'password123',
    ]);

    $response->assertForbidden()
        ->assertJsonPath('code', 'APP_INACTIVE');
});

test('archived app returns 410 gone', function () {
    $app = StudioApp::factory()->archived()->create();

    $response = $this->postJson("/api/{$app->api_namespace}/auth/register", [
        'name' => 'Test User',
        'email' => 'test@example.com',
        'password' => 'password123',
        'password_confirmation' => 'password123',
    ]);

    $response->assertStatus(410)
        ->assertJsonPath('code', 'APP_ARCHIVED');
});

test('unknown app returns 404', function () {
    $response = $this->postJson('/api/nonexistent-app/auth/login', [
        'email' => 'test@example.com',
        'password' => 'password123',
    ]);

    $response->assertNotFound()
        ->assertJsonPath('success', false);
});

test('me returns user app and membership', function () {
    $app = StudioApp::factory()->create();
    $user = User::factory()->create();
    AppUserMembership::factory()->for($app, 'studioApp')->for($user)->create();

    $token = $user->createToken($app->api_namespace)->plainTextToken;

    $response = $this->withToken($token)
        ->getJson("/api/{$app->api_namespace}/auth/me");

    $response->assertOk()
        ->assertJsonPath('success', true)
        ->assertJsonStructure(['data' => ['user', 'app', 'membership']])
        ->assertJsonPath('data.user.id', $user->id)
        ->assertJsonPath('data.app.api_namespace', $app->api_namespace);
});

test('me blocks access without active membership', function () {
    $app = StudioApp::factory()->create();
    $otherApp = StudioApp::factory()->create();
    $user = User::factory()->create();
    AppUserMembership::factory()->for($app, 'studioApp')->for($user)->create();

    $token = $user->createToken($app->api_namespace)->plainTextToken;

    $response = $this->withToken($token)
        ->getJson("/api/{$otherApp->api_namespace}/auth/me");

    $response->assertForbidden();
});

test('logout revokes current token', function () {
    $app = StudioApp::factory()->create();
    $user = User::factory()->create();
    AppUserMembership::factory()->for($app, 'studioApp')->for($user)->create();

    $token = $user->createToken($app->api_namespace)->plainTextToken;

    $this->withToken($token)
        ->postJson("/api/{$app->api_namespace}/auth/logout")
        ->assertOk()
        ->assertJsonPath('success', true);

    expect($user->tokens()->count())->toBe(0);
});

test('maintenance app returns 503 with code', function () {
    $app = StudioApp::factory()->create(['status' => StudioAppStatus::Maintenance]);

    $response = $this->postJson("/api/{$app->api_namespace}/auth/login", [
        'email' => 'test@example.com',
        'password' => 'password',
    ]);

    $response->assertStatus(503)
        ->assertJsonPath('code', 'APP_MAINTENANCE');
});
