<?php

use App\Models\AppSetting;
use App\Models\StudioApp;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('app setting can be created', function () {
    $app = StudioApp::factory()->create();

    $setting = AppSetting::factory()->for($app, 'studioApp')->create([
        'key' => 'support_email',
        'value' => 'help@example.com',
        'type' => 'email',
    ]);

    expect($setting)->toBeInstanceOf(AppSetting::class)
        ->and($setting->key)->toBe('support_email')
        ->and($setting->type)->toBe('email');
});

test('app setting belongs to studio app', function () {
    $app = StudioApp::factory()->create();
    $setting = AppSetting::factory()->for($app, 'studioApp')->create();

    expect($setting->studioApp)->toBeInstanceOf(StudioApp::class)
        ->and($setting->studioApp->id)->toBe($app->id);
});

test('duplicate key blocked for same app', function () {
    $app = StudioApp::factory()->create();
    AppSetting::factory()->for($app, 'studioApp')->create(['key' => 'my_key']);

    expect(fn () => AppSetting::factory()->for($app, 'studioApp')->create(['key' => 'my_key']))
        ->toThrow(QueryException::class);
});

test('same key allowed across different apps', function () {
    $appA = StudioApp::factory()->create();
    $appB = StudioApp::factory()->create();

    $settingA = AppSetting::factory()->for($appA, 'studioApp')->create(['key' => 'my_key']);
    $settingB = AppSetting::factory()->for($appB, 'studioApp')->create(['key' => 'my_key']);

    expect($settingA->key)->toBe('my_key')
        ->and($settingB->key)->toBe('my_key')
        ->and($settingA->studio_app_id)->not->toBe($settingB->studio_app_id);
});

test('value cast works for string', function () {
    $app = StudioApp::factory()->create();
    $setting = AppSetting::factory()->for($app, 'studioApp')->create([
        'key' => 'support_url',
        'value' => 'https://example.com',
        'type' => 'string',
    ]);

    $fresh = AppSetting::find($setting->id);

    expect($fresh->value)->toBe('https://example.com');
});

test('value cast works for array', function () {
    $app = StudioApp::factory()->create();
    $setting = AppSetting::factory()->for($app, 'studioApp')->create([
        'key' => 'allowed_roles',
        'value' => ['admin', 'editor'],
        'type' => 'array',
    ]);

    $fresh = AppSetting::find($setting->id);

    expect($fresh->value)->toBe(['admin', 'editor']);
});

test('isPublic helper returns correct value', function () {
    $app = StudioApp::factory()->create();

    $public = AppSetting::factory()->public()->for($app, 'studioApp')->create();
    $private = AppSetting::factory()->private()->for($app, 'studioApp')->create();

    expect($public->isPublic())->toBeTrue()
        ->and($public->isPrivate())->toBeFalse()
        ->and($private->isPublic())->toBeFalse()
        ->and($private->isPrivate())->toBeTrue();
});

test('studio app has many app settings', function () {
    $app = StudioApp::factory()->create();
    AppSetting::factory()->for($app, 'studioApp')->count(3)->create();

    expect($app->appSettings)->toHaveCount(3);
});

test('studio app public settings scope returns only public', function () {
    $app = StudioApp::factory()->create();
    AppSetting::factory()->public()->for($app, 'studioApp')->count(2)->create();
    AppSetting::factory()->private()->for($app, 'studioApp')->count(3)->create();

    expect($app->publicSettings)->toHaveCount(2);
});
