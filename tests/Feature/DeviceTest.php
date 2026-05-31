<?php

use App\Enums\DeviceStatus;
use App\Models\Device;
use App\Models\DeviceType;
use App\Models\StudioApp;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('device can be created', function () {
    $app = StudioApp::factory()->create();
    $device = Device::factory()->for($app, 'studioApp')->create();

    expect($device)->toBeInstanceOf(Device::class)
        ->and($device->studio_app_id)->toBe($app->id);
});

test('device belongs to studio app', function () {
    $app = StudioApp::factory()->create();
    $device = Device::factory()->for($app, 'studioApp')->create();

    expect($device->studioApp->id)->toBe($app->id);
});

test('device belongs to device type', function () {
    $app = StudioApp::factory()->create();
    $deviceType = DeviceType::factory()->for($app, 'studioApp')->create();
    $device = Device::factory()->for($app, 'studioApp')->create(['device_type_id' => $deviceType->id]);

    expect($device->deviceType->id)->toBe($deviceType->id);
});

test('device belongs to registered user', function () {
    $app = StudioApp::factory()->create();
    $user = User::factory()->create();
    $device = Device::factory()->for($app, 'studioApp')->create(['registered_by_user_id' => $user->id]);

    expect($device->registeredBy->id)->toBe($user->id);
});

test('uuid is auto-generated', function () {
    $app = StudioApp::factory()->create();
    $device = Device::factory()->for($app, 'studioApp')->create();

    expect($device->uuid)->not->toBeNull()
        ->and($device->uuid)->toMatch('/^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$/');
});

test('metadata and capabilities casts work', function () {
    $app = StudioApp::factory()->create();
    $device = Device::factory()->for($app, 'studioApp')->create([
        'metadata' => ['env' => 'prod'],
        'capabilities' => ['nfc'],
    ]);

    expect($device->fresh()->metadata)->toBeArray()->and($device->fresh()->metadata['env'])->toBe('prod')
        ->and($device->fresh()->capabilities)->toBeArray()->and($device->fresh()->capabilities)->toContain('nfc');
});

test('status helper methods work', function () {
    $app = StudioApp::factory()->create();

    $active = Device::factory()->for($app, 'studioApp')->create(['status' => 'active']);
    $pending = Device::factory()->for($app, 'studioApp')->create(['status' => 'pending']);
    $suspended = Device::factory()->for($app, 'studioApp')->create(['status' => 'suspended']);
    $revoked = Device::factory()->for($app, 'studioApp')->create(['status' => 'revoked']);

    expect($active->isActive())->toBeTrue()
        ->and($pending->isPending())->toBeTrue()
        ->and($suspended->isSuspended())->toBeTrue()
        ->and($revoked->isRevoked())->toBeTrue();
});

test('trust helper methods work', function () {
    $app = StudioApp::factory()->create();

    $trusted = Device::factory()->for($app, 'studioApp')->create(['trust_level' => 'trusted']);
    $blocked = Device::factory()->for($app, 'studioApp')->create(['trust_level' => 'blocked']);

    expect($trusted->isTrusted())->toBeTrue()
        ->and($blocked->isBlocked())->toBeTrue();
});

test('revoke helper sets status and revoked_at', function () {
    $app = StudioApp::factory()->create();
    $device = Device::factory()->for($app, 'studioApp')->create(['status' => 'active']);

    $device->revoke();

    expect($device->fresh()->status)->toBe(DeviceStatus::Revoked)
        ->and($device->fresh()->revoked_at)->not->toBeNull();
});

test('external_id uniqueness is app-scoped', function () {
    $app1 = StudioApp::factory()->create();
    $app2 = StudioApp::factory()->create();

    Device::factory()->for($app1, 'studioApp')->create(['external_id' => 'device-abc']);

    // Same external_id on different app is allowed
    $device2 = Device::factory()->for($app2, 'studioApp')->create(['external_id' => 'device-abc']);
    expect($device2)->toBeInstanceOf(Device::class);

    // Same external_id on same app is blocked
    expect(fn () => Device::factory()->for($app1, 'studioApp')->create(['external_id' => 'device-abc']))
        ->toThrow(QueryException::class);
});
