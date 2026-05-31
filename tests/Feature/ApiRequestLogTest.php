<?php

use App\Models\ApiRequestLog;
use App\Models\StudioApp;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('log can be created', function () {
    $log = ApiRequestLog::factory()->create();

    expect(ApiRequestLog::count())->toBe(1)
        ->and($log->id)->not->toBeNull();
});

test('log belongs to a studio app', function () {
    $app = StudioApp::factory()->create();
    $log = ApiRequestLog::factory()->for($app, 'studioApp')->create();

    expect($log->studioApp)->not->toBeNull()
        ->and($log->studioApp->id)->toBe($app->id);
});

test('log belongs to a user', function () {
    $user = User::factory()->create();
    $log = ApiRequestLog::factory()->for($user)->create();

    expect($log->user)->not->toBeNull()
        ->and($log->user->id)->toBe($user->id);
});

test('studio app has many api request logs', function () {
    $app = StudioApp::factory()->create();
    ApiRequestLog::factory()->for($app, 'studioApp')->count(3)->create();

    expect($app->apiRequestLogs)->toHaveCount(3);
});

test('user has many api request logs', function () {
    $user = User::factory()->create();
    ApiRequestLog::factory()->for($user)->count(2)->create();

    expect($user->apiRequestLogs)->toHaveCount(2);
});

test('request_payload casts to array', function () {
    $log = ApiRequestLog::factory()->create([
        'request_payload' => ['key' => 'value'],
    ]);

    expect($log->fresh()->request_payload)->toBeArray()
        ->and($log->fresh()->request_payload['key'])->toBe('value');
});

test('response_payload casts to array', function () {
    $log = ApiRequestLog::factory()->create([
        'response_payload' => ['token' => '[REDACTED]'],
    ]);

    expect($log->fresh()->response_payload)->toBeArray()
        ->and($log->fresh()->response_payload['token'])->toBe('[REDACTED]');
});

test('log can have null studio_app_id when app not resolved', function () {
    $log = ApiRequestLog::factory()->create(['studio_app_id' => null]);

    expect($log->studio_app_id)->toBeNull()
        ->and($log->studioApp)->toBeNull();
});

test('log can have null user_id for unauthenticated requests', function () {
    $log = ApiRequestLog::factory()->create(['user_id' => null]);

    expect($log->user_id)->toBeNull()
        ->and($log->user)->toBeNull();
});
