<?php

use App\Models\FeatureFlag;
use App\Models\StudioApp;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('feature flag can be created', function () {
    $app = StudioApp::factory()->create();

    $flag = FeatureFlag::factory()->for($app, 'studioApp')->create([
        'key' => 'dark_mode',
        'name' => 'Dark Mode',
    ]);

    expect($flag)->toBeInstanceOf(FeatureFlag::class)
        ->and($flag->key)->toBe('dark_mode')
        ->and($flag->name)->toBe('Dark Mode');
});

test('feature flag belongs to studio app', function () {
    $app = StudioApp::factory()->create();
    $flag = FeatureFlag::factory()->for($app, 'studioApp')->create();

    expect($flag->studioApp)->toBeInstanceOf(StudioApp::class)
        ->and($flag->studioApp->id)->toBe($app->id);
});

test('duplicate key blocked for same app', function () {
    $app = StudioApp::factory()->create();
    FeatureFlag::factory()->for($app, 'studioApp')->create(['key' => 'my_flag']);

    expect(fn () => FeatureFlag::factory()->for($app, 'studioApp')->create(['key' => 'my_flag']))
        ->toThrow(QueryException::class);
});

test('same key allowed across different apps', function () {
    $appA = StudioApp::factory()->create();
    $appB = StudioApp::factory()->create();

    $flagA = FeatureFlag::factory()->for($appA, 'studioApp')->create(['key' => 'my_flag']);
    $flagB = FeatureFlag::factory()->for($appB, 'studioApp')->create(['key' => 'my_flag']);

    expect($flagA->key)->toBe('my_flag')
        ->and($flagB->key)->toBe('my_flag')
        ->and($flagA->studio_app_id)->not->toBe($flagB->studio_app_id);
});

test('conditions cast works', function () {
    $app = StudioApp::factory()->create();
    $flag = FeatureFlag::factory()->for($app, 'studioApp')->create([
        'key' => 'beta_users',
        'conditions' => ['user_role' => 'beta', 'min_version' => '2.0'],
    ]);

    $fresh = FeatureFlag::find($flag->id);

    expect($fresh->conditions)->toBe(['user_role' => 'beta', 'min_version' => '2.0']);
});

test('enabled flag with no schedule is active', function () {
    $app = StudioApp::factory()->create();
    $flag = FeatureFlag::factory()->enabled()->for($app, 'studioApp')->create();

    expect($flag->isActive())->toBeTrue();
});

test('disabled flag is not active', function () {
    $app = StudioApp::factory()->create();
    $flag = FeatureFlag::factory()->disabled()->for($app, 'studioApp')->create();

    expect($flag->isActive())->toBeFalse();
});

test('starts_at in future means inactive', function () {
    $app = StudioApp::factory()->create();
    $flag = FeatureFlag::factory()->scheduledFuture()->for($app, 'studioApp')->create();

    expect($flag->isActive())->toBeFalse()
        ->and($flag->isWithinSchedule())->toBeFalse();
});

test('ends_at in past means inactive', function () {
    $app = StudioApp::factory()->create();
    $flag = FeatureFlag::factory()->expired()->for($app, 'studioApp')->create();

    expect($flag->isActive())->toBeFalse()
        ->and($flag->isWithinSchedule())->toBeFalse();
});

test('enabled flag within schedule is active', function () {
    $app = StudioApp::factory()->create();
    $flag = FeatureFlag::factory()->enabled()->for($app, 'studioApp')->create([
        'starts_at' => now()->subDay(),
        'ends_at' => now()->addDay(),
    ]);

    expect($flag->isActive())->toBeTrue()
        ->and($flag->isWithinSchedule())->toBeTrue();
});

test('isPublic returns correct value', function () {
    $app = StudioApp::factory()->create();

    $public = FeatureFlag::factory()->public()->for($app, 'studioApp')->create();
    $private = FeatureFlag::factory()->private()->for($app, 'studioApp')->create();

    expect($public->isPublic())->toBeTrue()
        ->and($private->isPublic())->toBeFalse();
});

test('studio app has many feature flags', function () {
    $app = StudioApp::factory()->create();
    FeatureFlag::factory()->for($app, 'studioApp')->count(4)->create();

    expect($app->featureFlags)->toHaveCount(4);
});

test('studio app public feature flags scope returns only public', function () {
    $app = StudioApp::factory()->create();
    FeatureFlag::factory()->public()->for($app, 'studioApp')->count(3)->create();
    FeatureFlag::factory()->private()->for($app, 'studioApp')->count(2)->create();

    expect($app->publicFeatureFlags)->toHaveCount(3);
});
