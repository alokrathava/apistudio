<?php

use App\Models\AppModule;
use App\Models\StudioApp;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('app module belongs to a studio app', function () {
    $app = StudioApp::factory()->create();
    $module = AppModule::factory()->forApp($app)->withKey('auth')->create();

    expect($module->studioApp)->toBeInstanceOf(StudioApp::class)
        ->and($module->studioApp->id)->toBe($app->id);
});

test('app module can be created with settings', function () {
    $module = AppModule::factory()->create([
        'settings' => ['timeout' => 30, 'retries' => 3],
    ]);

    expect($module->settings)->toBeArray()
        ->and($module->settings['timeout'])->toBe(30);
});

test('duplicate module_key is blocked for the same app', function () {
    $app = StudioApp::factory()->create();

    AppModule::factory()->forApp($app)->withKey('auth')->create();

    expect(fn () => AppModule::factory()->forApp($app)->withKey('auth')->create())
        ->toThrow(QueryException::class);
});

test('same module_key is allowed for different apps', function () {
    $appA = StudioApp::factory()->create(['slug' => 'app-a', 'api_namespace' => 'app-a']);
    $appB = StudioApp::factory()->create(['slug' => 'app-b', 'api_namespace' => 'app-b']);

    $moduleA = AppModule::factory()->forApp($appA)->withKey('auth')->create();
    $moduleB = AppModule::factory()->forApp($appB)->withKey('auth')->create();

    expect($moduleA->module_key)->toBe('auth')
        ->and($moduleB->module_key)->toBe('auth')
        ->and($moduleA->studio_app_id)->not->toBe($moduleB->studio_app_id);
});

test('app module is deleted when its studio app is deleted', function () {
    $app = StudioApp::factory()->create();
    $module = AppModule::factory()->forApp($app)->create();

    $app->forceDelete();

    expect(AppModule::find($module->id))->toBeNull();
});

test('app module is_enabled defaults to true', function () {
    $module = AppModule::factory()->create();

    expect($module->is_enabled)->toBeTrue();
});

test('app module can be disabled', function () {
    $module = AppModule::factory()->disabled()->create();

    expect($module->is_enabled)->toBeFalse();
});
