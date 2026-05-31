<?php

use App\Enums\StudioAppStatus;
use App\Models\StudioApp;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('studio app can be created', function () {
    $app = StudioApp::factory()->create([
        'name' => 'My App',
        'slug' => 'my-app',
        'api_namespace' => 'my-app',
        'status' => StudioAppStatus::Active,
    ]);

    expect($app)->toBeInstanceOf(StudioApp::class)
        ->and($app->name)->toBe('My App')
        ->and($app->slug)->toBe('my-app')
        ->and($app->status)->toBe(StudioAppStatus::Active)
        ->and($app->is_enabled)->toBeTrue()
        ->and($app->uuid)->not->toBeNull();
});

test('studio app uuid is auto-generated', function () {
    $app = StudioApp::factory()->create();

    expect($app->uuid)->not->toBeNull()
        ->and(strlen($app->uuid))->toBe(36);
});

test('studio app soft deletes', function () {
    $app = StudioApp::factory()->create();
    $id = $app->id;

    $app->delete();

    expect(StudioApp::find($id))->toBeNull()
        ->and(StudioApp::withTrashed()->find($id))->not->toBeNull();
});

test('studio app slug must be unique', function () {
    StudioApp::factory()->create(['slug' => 'duplicate-slug', 'api_namespace' => 'first']);

    expect(fn () => StudioApp::factory()->create(['slug' => 'duplicate-slug', 'api_namespace' => 'second']))
        ->toThrow(QueryException::class);
});

test('studio app api_namespace must be unique', function () {
    StudioApp::factory()->create(['slug' => 'first-app', 'api_namespace' => 'shared-namespace']);

    expect(fn () => StudioApp::factory()->create(['slug' => 'second-app', 'api_namespace' => 'shared-namespace']))
        ->toThrow(QueryException::class);
});

test('studio app metadata is cast to array', function () {
    $app = StudioApp::factory()->create(['metadata' => ['key' => 'value']]);

    expect($app->metadata)->toBeArray()
        ->and($app->metadata['key'])->toBe('value');
});

test('studio app has many modules', function () {
    $app = StudioApp::factory()
        ->hasAppModules(3)
        ->create();

    expect($app->appModules)->toHaveCount(3);
});

test('studio app has many keys', function () {
    $app = StudioApp::factory()
        ->hasAppKeys(2)
        ->create();

    expect($app->appKeys)->toHaveCount(2);
});
