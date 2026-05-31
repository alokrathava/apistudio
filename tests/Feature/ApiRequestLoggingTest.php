<?php

use App\Models\ApiRequestLog;
use App\Models\AppUserMembership;
use App\Models\StudioApp;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('app-scoped api request creates a log entry', function () {
    $app = StudioApp::factory()->create();

    $this->getJson("/api/{$app->api_namespace}/status");

    expect(ApiRequestLog::count())->toBe(1);
});

test('log includes studio_app_id', function () {
    $app = StudioApp::factory()->create();

    $this->getJson("/api/{$app->api_namespace}/status");

    $log = ApiRequestLog::first();
    expect($log->studio_app_id)->toBe($app->id);
});

test('authenticated request includes user_id', function () {
    $app = StudioApp::factory()->create();
    $user = User::factory()->create();
    AppUserMembership::factory()->for($app, 'studioApp')->for($user)->create();

    $token = $user->createToken($app->api_namespace)->plainTextToken;

    $this->withToken($token)->getJson("/api/{$app->api_namespace}/auth/me");

    $log = ApiRequestLog::first();
    expect($log->user_id)->toBe($user->id);
});

test('status code is stored', function () {
    $app = StudioApp::factory()->create();

    $this->getJson("/api/{$app->api_namespace}/status");

    $log = ApiRequestLog::first();
    expect($log->status_code)->toBe(200);
});

test('duration_ms is stored', function () {
    $app = StudioApp::factory()->create();

    $this->getJson("/api/{$app->api_namespace}/status");

    $log = ApiRequestLog::first();
    expect($log->duration_ms)->toBeInt()->toBeGreaterThanOrEqual(0);
});

test('method and path are stored', function () {
    $app = StudioApp::factory()->create();

    $this->getJson("/api/{$app->api_namespace}/status");

    $log = ApiRequestLog::first();
    expect($log->method)->toBe('GET')
        ->and($log->path)->toBe("/api/{$app->api_namespace}/status");
});

test('login request redacts password from request_payload', function () {
    $app = StudioApp::factory()->create();
    $user = User::factory()->create(['password' => bcrypt('password123')]);
    AppUserMembership::factory()->for($app, 'studioApp')->for($user)->create();

    $this->postJson("/api/{$app->api_namespace}/auth/login", [
        'email' => $user->email,
        'password' => 'password123',
    ]);

    $log = ApiRequestLog::first();

    expect($log->request_payload)->not->toBeNull()
        ->and($log->request_payload['password'])->toBe('[REDACTED]')
        ->and($log->request_payload['email'])->toBe($user->email);
});

test('register request redacts password from request_payload', function () {
    $app = StudioApp::factory()->create();

    $this->postJson("/api/{$app->api_namespace}/auth/register", [
        'name' => 'Test User',
        'email' => 'test@example.com',
        'password' => 'password123',
        'password_confirmation' => 'password123',
    ]);

    $log = ApiRequestLog::first();

    expect($log->request_payload)->not->toBeNull()
        ->and($log->request_payload['password'])->toBe('[REDACTED]')
        ->and($log->request_payload['password_confirmation'])->toBe('[REDACTED]');
});

test('login response redacts token from response_payload', function () {
    $app = StudioApp::factory()->create();
    $user = User::factory()->create(['password' => bcrypt('password123')]);
    AppUserMembership::factory()->for($app, 'studioApp')->for($user)->create();

    $this->postJson("/api/{$app->api_namespace}/auth/login", [
        'email' => $user->email,
        'password' => 'password123',
    ]);

    $log = ApiRequestLog::first();

    expect($log->response_payload)->not->toBeNull()
        ->and($log->response_payload['data']['token'])->toBe('[REDACTED]');
});

test('register response redacts token from response_payload', function () {
    $app = StudioApp::factory()->create();

    $this->postJson("/api/{$app->api_namespace}/auth/register", [
        'name' => 'Test User',
        'email' => 'test@example.com',
        'password' => 'password123',
        'password_confirmation' => 'password123',
    ]);

    $log = ApiRequestLog::first();

    expect($log->response_payload)->not->toBeNull()
        ->and($log->response_payload['data']['token'])->toBe('[REDACTED]');
});

test('failed request is logged with status code', function () {
    $app = StudioApp::factory()->create();

    $this->postJson("/api/{$app->api_namespace}/auth/login", [
        'email' => 'nobody@example.com',
        'password' => 'wrong',
    ]);

    $log = ApiRequestLog::first();
    expect($log)->not->toBeNull()
        ->and($log->status_code)->toBeGreaterThanOrEqual(400);
});

test('unauthenticated request logs null user_id', function () {
    $app = StudioApp::factory()->create();

    $this->getJson("/api/{$app->api_namespace}/status");

    $log = ApiRequestLog::first();
    expect($log->user_id)->toBeNull();
});

test('route name is stored', function () {
    $app = StudioApp::factory()->create();

    $this->getJson("/api/{$app->api_namespace}/status");

    $log = ApiRequestLog::first();
    expect($log->route_name)->toBe('api.app.status');
});

test('public settings are not leaked through log redaction', function () {
    $app = StudioApp::factory()->create();
    $user = User::factory()->create();
    AppUserMembership::factory()->for($app, 'studioApp')->for($user)->create();

    $token = $user->createToken($app->api_namespace)->plainTextToken;

    $this->withToken($token)->getJson("/api/{$app->api_namespace}/settings");

    $log = ApiRequestLog::first();

    // The response_payload should not include any secret/token values
    if ($log->response_payload !== null) {
        $payloadJson = json_encode($log->response_payload);
        expect($payloadJson)->not->toContain('Bearer')
            ->not->toContain($token);
    }

    expect(true)->toBeTrue();
});
