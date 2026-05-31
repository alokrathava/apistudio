<?php

use App\Models\Device;
use App\Models\DeviceCheckIn;
use App\Models\StudioApp;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('check-in can be created', function () {
    $app = StudioApp::factory()->create();
    $device = Device::factory()->for($app, 'studioApp')->create();

    $checkIn = DeviceCheckIn::factory()
        ->for($app, 'studioApp')
        ->for($device)
        ->create();

    expect($checkIn)->toBeInstanceOf(DeviceCheckIn::class)
        ->and($checkIn->device_id)->toBe($device->id);
});

test('check-in belongs to studio app', function () {
    $app = StudioApp::factory()->create();
    $device = Device::factory()->for($app, 'studioApp')->create();
    $checkIn = DeviceCheckIn::factory()->for($app, 'studioApp')->for($device)->create();

    expect($checkIn->studioApp->id)->toBe($app->id);
});

test('check-in belongs to device', function () {
    $app = StudioApp::factory()->create();
    $device = Device::factory()->for($app, 'studioApp')->create();
    $checkIn = DeviceCheckIn::factory()->for($app, 'studioApp')->for($device)->create();

    expect($checkIn->device->id)->toBe($device->id);
});

test('check-in belongs to user', function () {
    $app = StudioApp::factory()->create();
    $user = User::factory()->create();
    $device = Device::factory()->for($app, 'studioApp')->create();
    $checkIn = DeviceCheckIn::factory()->for($app, 'studioApp')->for($device)->create(['user_id' => $user->id]);

    expect($checkIn->user->id)->toBe($user->id);
});

test('health telemetry metadata casts work', function () {
    $app = StudioApp::factory()->create();
    $device = Device::factory()->for($app, 'studioApp')->create();

    $checkIn = DeviceCheckIn::factory()->for($app, 'studioApp')->for($device)->create([
        'health' => ['cpu' => 30],
        'telemetry' => ['temp' => 22.5],
        'metadata' => ['region' => 'us-west'],
    ]);

    $fresh = $checkIn->fresh();
    expect($fresh->health)->toBeArray()->and($fresh->health['cpu'])->toBe(30)
        ->and($fresh->telemetry)->toBeArray()->and($fresh->telemetry['temp'])->toBe(22.5)
        ->and($fresh->metadata)->toBeArray()->and($fresh->metadata['region'])->toBe('us-west');
});

test('creating a check-in updates device last_seen_at', function () {
    $app = StudioApp::factory()->create();
    $device = Device::factory()->for($app, 'studioApp')->create(['last_seen_at' => null]);

    $device->markSeen();

    expect($device->fresh()->last_seen_at)->not->toBeNull();
});

test('creating a check-in updates device last_ip_address', function () {
    $app = StudioApp::factory()->create();
    $device = Device::factory()->for($app, 'studioApp')->create(['last_ip_address' => null]);

    $device->markSeen('192.168.1.1');

    expect($device->fresh()->last_ip_address)->toBe('192.168.1.1');
});
