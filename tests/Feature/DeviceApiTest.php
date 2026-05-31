<?php

use App\Models\AppUserMembership;
use App\Models\Device;
use App\Models\DeviceCheckIn;
use App\Models\DeviceType;
use App\Models\StudioApp;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

function makeDeviceMember(StudioApp $app): array
{
    $user = User::factory()->create();
    AppUserMembership::factory()->for($app, 'studioApp')->for($user)->create();
    $token = $user->createToken($app->api_namespace)->plainTextToken;

    return [$user, $token];
}

// --- Registration ---

test('authenticated active app member can register device', function () {
    $app = StudioApp::factory()->create();
    [, $token] = makeDeviceMember($app);

    $response = $this->withToken($token)->postJson("/api/{$app->api_namespace}/devices/register", [
        'platform' => 'android',
        'app_version' => '1.0.0',
    ]);

    $response->assertCreated()
        ->assertJsonStructure(['data' => ['uuid', 'status', 'trust_level']]);
});

test('registered device belongs to resolved app', function () {
    $app = StudioApp::factory()->create();
    [, $token] = makeDeviceMember($app);

    $this->withToken($token)->postJson("/api/{$app->api_namespace}/devices/register");

    $device = Device::first();
    expect($device->studio_app_id)->toBe($app->id);
});

test('device type must belong to same app', function () {
    $app1 = StudioApp::factory()->create();
    $app2 = StudioApp::factory()->create();
    $otherType = DeviceType::factory()->for($app2, 'studioApp')->create();

    [, $token] = makeDeviceMember($app1);

    $response = $this->withToken($token)->postJson("/api/{$app1->api_namespace}/devices/register", [
        'device_type_id' => $otherType->id,
    ]);

    $response->assertNotFound();
});

test('unauthenticated user cannot register device', function () {
    $app = StudioApp::factory()->create();

    $this->postJson("/api/{$app->api_namespace}/devices/register")
        ->assertUnauthorized();
});

test('unknown app returns 404 on register', function () {
    $user = User::factory()->create();
    $token = $user->createToken('test')->plainTextToken;

    $this->withToken($token)->postJson('/api/nonexistent-app-xyz/devices/register')
        ->assertNotFound();
});

// --- Check-in ---

test('user can check in device for their app', function () {
    $app = StudioApp::factory()->create();
    [$user, $token] = makeDeviceMember($app);
    $device = Device::factory()->for($app, 'studioApp')->create(['registered_by_user_id' => $user->id]);

    $response = $this->withToken($token)->postJson("/api/{$app->api_namespace}/devices/check-in", [
        'uuid' => $device->uuid,
        'battery_level' => 80,
    ]);

    $response->assertCreated();
});

test('check-in updates last_seen_at', function () {
    $app = StudioApp::factory()->create();
    [$user, $token] = makeDeviceMember($app);
    $device = Device::factory()->for($app, 'studioApp')->create(['last_seen_at' => null]);

    $this->withToken($token)->postJson("/api/{$app->api_namespace}/devices/check-in", [
        'uuid' => $device->uuid,
    ]);

    expect($device->fresh()->last_seen_at)->not->toBeNull();
});

test('check-in creates DeviceCheckIn record', function () {
    $app = StudioApp::factory()->create();
    [$user, $token] = makeDeviceMember($app);
    $device = Device::factory()->for($app, 'studioApp')->create();

    $this->withToken($token)->postJson("/api/{$app->api_namespace}/devices/check-in", [
        'uuid' => $device->uuid,
    ]);

    expect(DeviceCheckIn::count())->toBe(1)
        ->and(DeviceCheckIn::first()->device_id)->toBe($device->id);
});

test('user cannot check in another apps device', function () {
    $app1 = StudioApp::factory()->create();
    $app2 = StudioApp::factory()->create();
    [, $token] = makeDeviceMember($app1);
    $device = Device::factory()->for($app2, 'studioApp')->create();

    $response = $this->withToken($token)->postJson("/api/{$app1->api_namespace}/devices/check-in", [
        'uuid' => $device->uuid,
    ]);

    $response->assertNotFound();
});

test('revoked device cannot check in', function () {
    $app = StudioApp::factory()->create();
    [, $token] = makeDeviceMember($app);
    $device = Device::factory()->for($app, 'studioApp')->revoked()->create();

    $response = $this->withToken($token)->postJson("/api/{$app->api_namespace}/devices/check-in", [
        'uuid' => $device->uuid,
    ]);

    $response->assertForbidden();
});

test('suspended device cannot check in', function () {
    $app = StudioApp::factory()->create();
    [, $token] = makeDeviceMember($app);
    $device = Device::factory()->for($app, 'studioApp')->suspended()->create();

    $response = $this->withToken($token)->postJson("/api/{$app->api_namespace}/devices/check-in", [
        'uuid' => $device->uuid,
    ]);

    $response->assertForbidden();
});

test('battery level outside 0-100 is rejected', function () {
    $app = StudioApp::factory()->create();
    [, $token] = makeDeviceMember($app);
    $device = Device::factory()->for($app, 'studioApp')->create();

    $response = $this->withToken($token)->postJson("/api/{$app->api_namespace}/devices/check-in", [
        'uuid' => $device->uuid,
        'battery_level' => 150,
    ]);

    $response->assertUnprocessable();
});

test('unknown device returns 404 on check-in', function () {
    $app = StudioApp::factory()->create();
    [, $token] = makeDeviceMember($app);

    $response = $this->withToken($token)->postJson("/api/{$app->api_namespace}/devices/check-in", [
        'uuid' => '00000000-0000-0000-0000-000000000000',
    ]);

    $response->assertNotFound();
});

// --- /devices/me ---

test('devices/me returns device for correct app', function () {
    $app = StudioApp::factory()->create();
    [, $token] = makeDeviceMember($app);
    $device = Device::factory()->for($app, 'studioApp')->create();

    $response = $this->withToken($token)->getJson("/api/{$app->api_namespace}/devices/me?uuid={$device->uuid}");

    $response->assertOk()
        ->assertJsonPath('data.uuid', $device->uuid);
});

test('devices/me blocks cross-app access', function () {
    $app1 = StudioApp::factory()->create();
    $app2 = StudioApp::factory()->create();
    [, $token] = makeDeviceMember($app1);
    $device = Device::factory()->for($app2, 'studioApp')->create();

    $response = $this->withToken($token)->getJson("/api/{$app1->api_namespace}/devices/me?uuid={$device->uuid}");

    $response->assertNotFound();
});

test('unknown device returns 404 on devices/me', function () {
    $app = StudioApp::factory()->create();
    [, $token] = makeDeviceMember($app);

    $response = $this->withToken($token)->getJson("/api/{$app->api_namespace}/devices/me?uuid=00000000-0000-0000-0000-000000000000");

    $response->assertNotFound();
});

// --- PATCH /devices/me ---

test('PATCH devices/me updates safe fields', function () {
    $app = StudioApp::factory()->create();
    [, $token] = makeDeviceMember($app);
    $device = Device::factory()->for($app, 'studioApp')->create(['name' => 'Old Name']);

    $response = $this->withToken($token)->patchJson("/api/{$app->api_namespace}/devices/me?uuid={$device->uuid}", [
        'name' => 'New Name',
        'app_version' => '2.0.0',
    ]);

    $response->assertOk()
        ->assertJsonPath('data.app_version', '2.0.0');

    expect($device->fresh()->name)->toBe('New Name');
});

test('PATCH devices/me does not allow changing studio_app_id', function () {
    $app1 = StudioApp::factory()->create();
    $app2 = StudioApp::factory()->create();
    [, $token] = makeDeviceMember($app1);
    $device = Device::factory()->for($app1, 'studioApp')->create();

    $this->withToken($token)->patchJson("/api/{$app1->api_namespace}/devices/me?uuid={$device->uuid}", [
        'studio_app_id' => $app2->id,
    ]);

    expect($device->fresh()->studio_app_id)->toBe($app1->id);
});
