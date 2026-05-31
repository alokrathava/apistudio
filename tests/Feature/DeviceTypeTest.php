<?php

use App\Models\DeviceType;
use App\Models\StudioApp;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('device type can be created', function () {
    $app = StudioApp::factory()->create();

    $deviceType = DeviceType::factory()->for($app, 'studioApp')->create([
        'key' => 'mobile-v1',
        'name' => 'Mobile V1',
        'category' => 'mobile',
    ]);

    expect($deviceType)->toBeInstanceOf(DeviceType::class)
        ->and($deviceType->key)->toBe('mobile-v1')
        ->and($deviceType->name)->toBe('Mobile V1');
});

test('device type belongs to studio app', function () {
    $app = StudioApp::factory()->create();
    $deviceType = DeviceType::factory()->for($app, 'studioApp')->create();

    expect($deviceType->studioApp->id)->toBe($app->id);
});

test('duplicate key is blocked for same app', function () {
    $app = StudioApp::factory()->create();
    DeviceType::factory()->for($app, 'studioApp')->create(['key' => 'sensor-v1']);

    expect(fn () => DeviceType::factory()->for($app, 'studioApp')->create(['key' => 'sensor-v1']))
        ->toThrow(QueryException::class);
});

test('same key is allowed across different apps', function () {
    $app1 = StudioApp::factory()->create();
    $app2 = StudioApp::factory()->create();

    $dt1 = DeviceType::factory()->for($app1, 'studioApp')->create(['key' => 'sensor-v1']);
    $dt2 = DeviceType::factory()->for($app2, 'studioApp')->create(['key' => 'sensor-v1']);

    expect($dt1->id)->not->toBe($dt2->id);
});

test('capabilities cast works', function () {
    $app = StudioApp::factory()->create();
    $deviceType = DeviceType::factory()->for($app, 'studioApp')->create([
        'capabilities' => ['gps', 'camera'],
    ]);

    expect($deviceType->fresh()->capabilities)->toBeArray()
        ->and($deviceType->fresh()->capabilities)->toContain('gps');
});

test('metadata cast works', function () {
    $app = StudioApp::factory()->create();
    $deviceType = DeviceType::factory()->for($app, 'studioApp')->create([
        'metadata' => ['vendor' => 'Acme'],
    ]);

    expect($deviceType->fresh()->metadata)->toBeArray()
        ->and($deviceType->fresh()->metadata['vendor'])->toBe('Acme');
});

test('isEnabled helper returns correct value', function () {
    $app = StudioApp::factory()->create();

    $enabled = DeviceType::factory()->for($app, 'studioApp')->create(['is_enabled' => true]);
    $disabled = DeviceType::factory()->for($app, 'studioApp')->create(['is_enabled' => false]);

    expect($enabled->isEnabled())->toBeTrue()
        ->and($disabled->isEnabled())->toBeFalse();
});
