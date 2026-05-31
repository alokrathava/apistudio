<?php

use App\Enums\StudioAppStatus;
use App\Models\AppSetting;
use App\Models\FeatureFlag;
use App\Models\StudioApp;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

// ─── Status Endpoint ──────────────────────────────────────────────────────────

test('GET /api/{app}/status returns app status for active app', function () {
    $app = StudioApp::factory()->create();

    $response = $this->getJson("/api/{$app->api_namespace}/status");

    $response->assertOk()
        ->assertJsonPath('success', true)
        ->assertJsonStructure(['data' => ['name', 'api_namespace', 'status', 'is_enabled', 'maintenance']])
        ->assertJsonPath('data.api_namespace', $app->api_namespace)
        ->assertJsonPath('data.status', 'active')
        ->assertJsonPath('data.maintenance', false);
});

test('GET /api/{app}/status works for maintenance app', function () {
    $app = StudioApp::factory()->create(['status' => StudioAppStatus::Maintenance]);

    $response = $this->getJson("/api/{$app->api_namespace}/status");

    $response->assertOk()
        ->assertJsonPath('data.status', 'maintenance')
        ->assertJsonPath('data.maintenance', true);
});

test('GET /api/{app}/status includes maintenance_message when set as public setting', function () {
    $app = StudioApp::factory()->create(['status' => StudioAppStatus::Maintenance]);
    AppSetting::factory()->for($app, 'studioApp')->public()->create([
        'key' => 'maintenance_message',
        'value' => 'We are down for maintenance.',
        'type' => 'string',
    ]);

    $response = $this->getJson("/api/{$app->api_namespace}/status");

    $response->assertOk()
        ->assertJsonPath('data.maintenance_message', 'We are down for maintenance.');
});

test('GET /api/{app}/status includes version info from public settings', function () {
    $app = StudioApp::factory()->create();
    AppSetting::factory()->for($app, 'studioApp')->public()->create([
        'key' => 'minimum_app_version',
        'value' => '2.0.0',
        'type' => 'string',
    ]);
    AppSetting::factory()->for($app, 'studioApp')->public()->create([
        'key' => 'latest_app_version',
        'value' => '3.1.0',
        'type' => 'string',
    ]);

    $response = $this->getJson("/api/{$app->api_namespace}/status");

    $response->assertOk()
        ->assertJsonPath('data.minimum_app_version', '2.0.0')
        ->assertJsonPath('data.latest_app_version', '3.1.0');
});

test('GET /api/{app}/status returns 404 for unknown app', function () {
    $this->getJson('/api/nonexistent-app/status')->assertNotFound();
});

// ─── Settings Endpoint ────────────────────────────────────────────────────────

test('GET /api/{app}/settings returns only public non-encrypted settings', function () {
    $app = StudioApp::factory()->create();
    AppSetting::factory()->public()->for($app, 'studioApp')->create([
        'key' => 'support_email',
        'value' => 'help@example.com',
        'type' => 'email',
    ]);
    AppSetting::factory()->private()->for($app, 'studioApp')->create([
        'key' => 'secret_key',
        'value' => 'super_secret',
        'type' => 'string',
    ]);

    $response = $this->getJson("/api/{$app->api_namespace}/settings");

    $response->assertOk()
        ->assertJsonCount(1, 'data.settings')
        ->assertJsonPath('data.settings.0.key', 'support_email');
});

test('private settings are not returned by settings endpoint', function () {
    $app = StudioApp::factory()->create();
    AppSetting::factory()->private()->for($app, 'studioApp')->count(3)->create();

    $response = $this->getJson("/api/{$app->api_namespace}/settings");

    $response->assertOk()->assertJsonCount(0, 'data.settings');
});

test('encrypted settings are not returned by settings endpoint', function () {
    $app = StudioApp::factory()->create();
    AppSetting::factory()->public()->encrypted()->for($app, 'studioApp')->create([
        'key' => 'api_secret',
        'value' => 'topsecret',
        'type' => 'string',
    ]);

    $response = $this->getJson("/api/{$app->api_namespace}/settings");

    $response->assertOk()->assertJsonCount(0, 'data.settings');
});

test('GET /api/{app}/settings returns correct fields', function () {
    $app = StudioApp::factory()->create();
    AppSetting::factory()->public()->for($app, 'studioApp')->create([
        'key' => 'terms_url',
        'label' => 'Terms URL',
        'value' => 'https://example.com/terms',
        'type' => 'url',
        'group' => 'legal',
    ]);

    $response = $this->getJson("/api/{$app->api_namespace}/settings");

    $response->assertOk()
        ->assertJsonStructure(['data' => ['settings' => [['key', 'label', 'value', 'type', 'group']]]])
        ->assertJsonPath('data.settings.0.key', 'terms_url')
        ->assertJsonPath('data.settings.0.label', 'Terms URL')
        ->assertJsonPath('data.settings.0.group', 'legal');
});

test('settings endpoint blocks disabled app', function () {
    $app = StudioApp::factory()->disabled()->create();

    $this->getJson("/api/{$app->api_namespace}/settings")
        ->assertForbidden()
        ->assertJsonPath('code', 'APP_DISABLED');
});

test('settings endpoint blocks archived app', function () {
    $app = StudioApp::factory()->archived()->create();

    $this->getJson("/api/{$app->api_namespace}/settings")
        ->assertStatus(410)
        ->assertJsonPath('code', 'APP_ARCHIVED');
});

test('settings endpoint blocks inactive app', function () {
    $app = StudioApp::factory()->inactive()->create();

    $this->getJson("/api/{$app->api_namespace}/settings")
        ->assertForbidden()
        ->assertJsonPath('code', 'APP_INACTIVE');
});

test('app A cannot read app B settings via app A namespace', function () {
    $appA = StudioApp::factory()->create();
    $appB = StudioApp::factory()->create();

    AppSetting::factory()->public()->for($appB, 'studioApp')->create([
        'key' => 'app_b_secret',
        'value' => 'only_app_b',
        'type' => 'string',
    ]);

    $response = $this->getJson("/api/{$appA->api_namespace}/settings");

    $response->assertOk()->assertJsonCount(0, 'data.settings');
});

// ─── Feature Flags Endpoint ───────────────────────────────────────────────────

test('GET /api/{app}/feature-flags returns only public flags', function () {
    $app = StudioApp::factory()->create();
    FeatureFlag::factory()->public()->enabled()->for($app, 'studioApp')->create(['key' => 'dark_mode']);
    FeatureFlag::factory()->private()->enabled()->for($app, 'studioApp')->create(['key' => 'internal_flag']);

    $response = $this->getJson("/api/{$app->api_namespace}/feature-flags");

    $response->assertOk()
        ->assertJsonCount(1, 'data.feature_flags')
        ->assertJsonPath('data.feature_flags.0.key', 'dark_mode');
});

test('disabled private flags are not exposed', function () {
    $app = StudioApp::factory()->create();
    FeatureFlag::factory()->private()->disabled()->for($app, 'studioApp')->create();

    $response = $this->getJson("/api/{$app->api_namespace}/feature-flags");

    $response->assertOk()->assertJsonCount(0, 'data.feature_flags');
});

test('feature flags endpoint returns correct fields', function () {
    $app = StudioApp::factory()->create();
    FeatureFlag::factory()->public()->enabled()->for($app, 'studioApp')->create([
        'key' => 'dark_mode',
        'name' => 'Dark Mode',
        'rollout_percentage' => 50,
    ]);

    $response = $this->getJson("/api/{$app->api_namespace}/feature-flags");

    $response->assertOk()
        ->assertJsonStructure(['data' => ['feature_flags' => [['key', 'name', 'is_enabled', 'is_active', 'rollout_percentage']]]])
        ->assertJsonPath('data.feature_flags.0.key', 'dark_mode')
        ->assertJsonPath('data.feature_flags.0.name', 'Dark Mode')
        ->assertJsonPath('data.feature_flags.0.rollout_percentage', 50);
});

test('active flag calculation: enabled with no schedule is active', function () {
    $app = StudioApp::factory()->create();
    FeatureFlag::factory()->public()->enabled()->for($app, 'studioApp')->create(['key' => 'my_flag']);

    $response = $this->getJson("/api/{$app->api_namespace}/feature-flags");

    $response->assertOk()->assertJsonPath('data.feature_flags.0.is_active', true);
});

test('active flag calculation: enabled but future starts_at is not active', function () {
    $app = StudioApp::factory()->create();
    FeatureFlag::factory()->public()->scheduledFuture()->for($app, 'studioApp')->create(['key' => 'upcoming']);

    $response = $this->getJson("/api/{$app->api_namespace}/feature-flags");

    $response->assertOk()->assertJsonPath('data.feature_flags.0.is_active', false);
});

test('active flag calculation: enabled but past ends_at is not active', function () {
    $app = StudioApp::factory()->create();
    FeatureFlag::factory()->public()->expired()->for($app, 'studioApp')->create(['key' => 'old_flag']);

    $response = $this->getJson("/api/{$app->api_namespace}/feature-flags");

    $response->assertOk()->assertJsonPath('data.feature_flags.0.is_active', false);
});

test('feature flags endpoint blocks disabled app', function () {
    $app = StudioApp::factory()->disabled()->create();

    $this->getJson("/api/{$app->api_namespace}/feature-flags")->assertForbidden();
});

test('app A cannot read app B feature flags via app A namespace', function () {
    $appA = StudioApp::factory()->create();
    $appB = StudioApp::factory()->create();

    FeatureFlag::factory()->public()->enabled()->for($appB, 'studioApp')->create(['key' => 'appb_flag']);

    $response = $this->getJson("/api/{$appA->api_namespace}/feature-flags");

    $response->assertOk()->assertJsonCount(0, 'data.feature_flags');
});

test('unknown app returns 404 on feature-flags endpoint', function () {
    $this->getJson('/api/nonexistent-app/feature-flags')->assertNotFound();
});
