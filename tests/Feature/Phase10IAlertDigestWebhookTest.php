<?php

use App\Enums\StudioAppStatus;
use App\Filament\Resources\AppHealthAlertNotifications\Pages\ListAppHealthAlertNotifications;
use App\Filament\Resources\StudioApps\Pages\AppWorkspace;
use App\Models\AppHealthAlert;
use App\Models\AppHealthAlertNotification;
use App\Models\AppSetting;
use App\Models\StudioApp;
use App\Models\User;
use App\Notifications\Health\AppHealthAlertDigestNotification;
use App\Notifications\Health\AppHealthAlertTriggeredNotification;
use App\Services\Health\AppHealthAlertNotifier;
use App\Services\Health\AppHealthNotificationSettings;
use App\Services\Health\AppHealthWebhookDelivery;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Notification;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;

uses(RefreshDatabase::class);

// ─── Helpers ──────────────────────────────────────────────────────────────────

function p10iAdmin(): User
{
    Role::firstOrCreate(['name' => 'super_admin', 'guard_name' => 'web']);
    $user = User::factory()->create();
    $user->assignRole('super_admin');

    return $user;
}

function p10iApp(array $settings = []): StudioApp
{
    $app = StudioApp::factory()->create([
        'status' => StudioAppStatus::Active,
        'is_enabled' => true,
        'api_namespace' => 'p10i-test-'.uniqid(),
    ]);

    foreach ($settings as $key => $value) {
        AppSetting::factory()->create([
            'studio_app_id' => $app->id,
            'key' => $key,
            'value' => $value,
        ]);
    }

    return $app->load('appSettings');
}

function p10iAlert(StudioApp $app, string $level = 'critical', string $type = 'high_error_rate'): AppHealthAlert
{
    return AppHealthAlert::factory()->create([
        'studio_app_id' => $app->id,
        'level' => $level,
        'type' => $type,
        'status' => 'open',
        'triggered_at' => now(),
    ]);
}

// ─── Digest settings ──────────────────────────────────────────────────────────

test('digest is disabled by default', function () {
    $app = p10iApp();
    $settings = AppHealthNotificationSettings::for($app);

    expect($settings->digestEnabled())->toBeFalse();
    expect($settings->digestFrequency())->toBe('daily');
});

test('digest frequency defaults to daily for invalid values', function () {
    $app = p10iApp(['health_notification_digest_frequency' => 'weekly']);
    $settings = AppHealthNotificationSettings::for($app);

    expect($settings->digestFrequency())->toBe('daily');
});

test('digest frequency accepts hourly', function () {
    $app = p10iApp(['health_notification_digest_frequency' => 'hourly']);
    $settings = AppHealthNotificationSettings::for($app);

    expect($settings->digestFrequency())->toBe('hourly');
});

test('digest uses same recipients as notification emails', function () {
    $app = p10iApp([
        'health_notification_emails' => 'ops@example.com,dev@example.com',
        'health_notification_digest_enabled' => 'true',
    ]);

    $settings = AppHealthNotificationSettings::for($app);

    expect($settings->notificationEmails())->toBe(['ops@example.com', 'dev@example.com']);
    expect($settings->digestEnabled())->toBeTrue();
});

// ─── Webhook settings ─────────────────────────────────────────────────────────

test('webhook is disabled by default', function () {
    $app = p10iApp();
    $settings = AppHealthNotificationSettings::for($app);

    expect($settings->webhookNotificationsEnabled())->toBeFalse();
    expect($settings->webhookUrl())->toBeNull();
    expect($settings->hasWebhookSecret())->toBeFalse();
});

test('webhook URL is validated and returned', function () {
    $app = p10iApp(['health_webhook_url' => 'https://hooks.example.com/api']);
    $settings = AppHealthNotificationSettings::for($app);

    expect($settings->webhookUrl())->toBe('https://hooks.example.com/api');
});

test('webhook secret is never exposed in safe settings array', function () {
    $app = p10iApp(['health_webhook_secret' => 'super-secret-key']);
    $settings = AppHealthNotificationSettings::for($app);

    $safe = $settings->toSafeArray();

    expect($safe)->not->toHaveKey('webhook_secret');
    expect(json_encode($safe))->not->toContain('super-secret-key');
    expect($safe['has_webhook_secret'])->toBeTrue();
});

test('webhook URL returning null for invalid URL', function () {
    $app = p10iApp(['health_webhook_url' => 'not-a-url']);
    $settings = AppHealthNotificationSettings::for($app);

    expect($settings->webhookUrl())->toBeNull();
});

// ─── Webhook delivery ─────────────────────────────────────────────────────────

test('webhook sends POST to configured URL on successful response', function () {
    Http::fake(['https://hooks.example.com/*' => Http::response('ok', 200)]);

    $app = p10iApp([
        'health_webhook_notifications_enabled' => 'true',
        'health_webhook_url' => 'https://hooks.example.com/api',
    ]);
    $alert = p10iAlert($app);

    $settings = AppHealthNotificationSettings::for($app);
    $delivery = new AppHealthWebhookDelivery($settings);
    $notif = $delivery->deliver($alert);

    Http::assertSentCount(1);
    expect($notif->status)->toBe('sent');
    expect($notif->channel)->toBe('webhook');
});

test('webhook includes X-API-Studio-Event header', function () {
    Http::fake(['https://hooks.example.com/*' => Http::response('ok', 200)]);

    $app = p10iApp([
        'health_webhook_url' => 'https://hooks.example.com/api',
    ]);
    $alert = p10iAlert($app);

    $settings = AppHealthNotificationSettings::for($app);
    (new AppHealthWebhookDelivery($settings))->deliver($alert);

    Http::assertSent(fn ($request) => $request->hasHeader('X-API-Studio-Event', 'api_studio.health_alert.triggered'));
});

test('webhook includes HMAC signature when secret is configured', function () {
    Http::fake(['https://hooks.example.com/*' => Http::response('ok', 200)]);

    $app = p10iApp([
        'health_webhook_url' => 'https://hooks.example.com/api',
        'health_webhook_secret' => 'my-secret',
    ]);
    $alert = p10iAlert($app);

    $settings = AppHealthNotificationSettings::for($app);
    (new AppHealthWebhookDelivery($settings))->deliver($alert);

    Http::assertSent(function ($request) {
        return $request->hasHeader('X-API-Studio-Signature')
            && str_starts_with($request->header('X-API-Studio-Signature')[0], 'sha256=');
    });
});

test('webhook HMAC signature is correct', function () {
    $capturedRequest = null;
    Http::fake(function ($request) use (&$capturedRequest) {
        $capturedRequest = $request;

        return Http::response('ok', 200);
    });

    $secret = 'test-hmac-secret';
    $app = p10iApp([
        'health_webhook_url' => 'https://hooks.example.com/api',
        'health_webhook_secret' => $secret,
    ]);
    $alert = p10iAlert($app);

    $settings = AppHealthNotificationSettings::for($app);
    (new AppHealthWebhookDelivery($settings))->deliver($alert);

    expect($capturedRequest)->not->toBeNull();
    $body = (string) $capturedRequest->body();
    $expected = 'sha256='.hash_hmac('sha256', $body, $secret);
    $actual = $capturedRequest->header('X-API-Studio-Signature')[0] ?? '';

    expect($actual)->toBe($expected);
});

test('webhook does not include secret in payload', function () {
    Http::fake(['*' => Http::response('ok', 200)]);

    $app = p10iApp([
        'health_webhook_url' => 'https://hooks.example.com/api',
        'health_webhook_secret' => 'never-expose-this',
    ]);
    $alert = p10iAlert($app);

    $settings = AppHealthNotificationSettings::for($app);
    $notif = (new AppHealthWebhookDelivery($settings))->deliver($alert);

    $payloadJson = json_encode($notif->payload);
    expect($payloadJson)->not->toContain('never-expose-this');

    Http::assertSent(function ($request) {
        return ! str_contains($request->body(), 'never-expose-this');
    });
});

test('webhook marks failed on non-2xx response', function () {
    Http::fake(['*' => Http::response('error', 500)]);

    $app = p10iApp(['health_webhook_url' => 'https://hooks.example.com/api']);
    $alert = p10iAlert($app);

    $settings = AppHealthNotificationSettings::for($app);
    $notif = (new AppHealthWebhookDelivery($settings))->deliver($alert);

    expect($notif->status)->toBe('failed');
    expect($notif->error_message)->toContain('500');
});

test('webhook marks skipped when URL is not configured', function () {
    $app = p10iApp(['health_webhook_notifications_enabled' => 'true']);
    $alert = p10iAlert($app);

    $settings = AppHealthNotificationSettings::for($app);
    $notif = (new AppHealthWebhookDelivery($settings))->deliver($alert);

    expect($notif->status)->toBe('skipped');
});

test('webhook creates notification history record', function () {
    Http::fake(['*' => Http::response('ok', 200)]);

    $app = p10iApp(['health_webhook_url' => 'https://hooks.example.com/api']);
    $alert = p10iAlert($app);

    $settings = AppHealthNotificationSettings::for($app);
    (new AppHealthWebhookDelivery($settings))->deliver($alert);

    expect(AppHealthAlertNotification::where('channel', 'webhook')->count())->toBe(1);
});

// ─── Notifier webhook integration ─────────────────────────────────────────────

test('notifier sends webhook when webhook enabled', function () {
    Http::fake(['*' => Http::response('ok', 200)]);
    Notification::fake();

    $app = p10iApp([
        'health_notifications_enabled' => 'true',
        'health_notify_critical' => 'true',
        'health_webhook_notifications_enabled' => 'true',
        'health_webhook_url' => 'https://hooks.example.com/api',
        'health_notification_cooldown_minutes' => '0',
    ]);
    $alert = p10iAlert($app, 'critical');

    (new AppHealthAlertNotifier)->notify($alert);

    Http::assertSentCount(1);
    expect(AppHealthAlertNotification::where('channel', 'webhook')->count())->toBe(1);
});

test('notifier email behavior still works when webhook is added', function () {
    Http::fake(['*' => Http::response('ok', 200)]);
    Notification::fake();

    $app = p10iApp([
        'health_notifications_enabled' => 'true',
        'health_notify_critical' => 'true',
        'health_notification_emails' => 'ops@example.com',
        'health_webhook_notifications_enabled' => 'true',
        'health_webhook_url' => 'https://hooks.example.com/api',
        'health_notification_cooldown_minutes' => '0',
    ]);
    $alert = p10iAlert($app, 'critical');

    (new AppHealthAlertNotifier)->notify($alert);

    expect(AppHealthAlertNotification::where('channel', 'email')->count())->toBe(1);
    expect(AppHealthAlertNotification::where('channel', 'webhook')->count())->toBe(1);
});

test('notifier does not send webhook when webhook disabled', function () {
    Http::fake();
    Notification::fake();

    $app = p10iApp([
        'health_notifications_enabled' => 'true',
        'health_notify_critical' => 'true',
        'health_webhook_notifications_enabled' => 'false',
        'health_webhook_url' => 'https://hooks.example.com/api',
    ]);
    $alert = p10iAlert($app, 'critical');

    (new AppHealthAlertNotifier)->notify($alert);

    Http::assertNothingSent();
    expect(AppHealthAlertNotification::where('channel', 'webhook')->count())->toBe(0);
});

test('webhook failure does not break alert evaluation', function () {
    Http::fake(['*' => Http::response('error', 500)]);
    Notification::fake();

    $app = p10iApp([
        'health_notifications_enabled' => 'true',
        'health_notify_critical' => 'true',
        'health_notification_emails' => 'ops@example.com',
        'health_webhook_notifications_enabled' => 'true',
        'health_webhook_url' => 'https://hooks.example.com/api',
        'health_notification_cooldown_minutes' => '0',
    ]);
    $alert = p10iAlert($app, 'critical');

    // Should not throw
    (new AppHealthAlertNotifier)->notify($alert);

    // Email still sent despite webhook failure
    expect(AppHealthAlertNotification::where('channel', 'email')->where('status', 'sent')->count())->toBe(1);
    expect(AppHealthAlertNotification::where('channel', 'webhook')->where('status', 'failed')->count())->toBe(1);
});

// ─── Digest command ───────────────────────────────────────────────────────────

test('digest command dry-run sends nothing', function () {
    Notification::fake();

    p10iApp([
        'health_notifications_enabled' => 'true',
        'health_notification_emails' => 'ops@example.com',
        'health_notification_digest_enabled' => 'true',
        'health_notification_digest_frequency' => 'daily',
    ]);

    $this->artisan('api-health:send-digest --dry-run')
        ->assertSuccessful();

    Notification::assertNothingSent();
    expect(AppHealthAlertNotification::count())->toBe(0);
});

test('digest command skips app with digest disabled', function () {
    Notification::fake();

    p10iApp([
        'health_notifications_enabled' => 'true',
        'health_notification_emails' => 'ops@example.com',
        'health_notification_digest_enabled' => 'false',
    ]);

    $this->artisan('api-health:send-digest')
        ->assertSuccessful();

    Notification::assertNothingSent();
});

test('digest command skips app with no recipients', function () {
    Notification::fake();

    p10iApp([
        'health_notifications_enabled' => 'true',
        'health_notification_digest_enabled' => 'true',
    ]);

    $this->artisan('api-health:send-digest')
        ->assertSuccessful();

    Notification::assertNothingSent();
});

test('digest command skips app with notifications disabled', function () {
    Notification::fake();

    p10iApp([
        'health_notifications_enabled' => 'false',
        'health_notification_digest_enabled' => 'true',
        'health_notification_emails' => 'ops@example.com',
    ]);

    $this->artisan('api-health:send-digest')
        ->assertSuccessful();

    Notification::assertNothingSent();
});

test('digest command sends email when enabled and recipients exist', function () {
    Notification::fake();

    p10iApp([
        'health_notifications_enabled' => 'true',
        'health_notification_emails' => 'ops@example.com',
        'health_notification_digest_enabled' => 'true',
        'health_notification_digest_frequency' => 'daily',
    ]);

    $this->artisan('api-health:send-digest')
        ->assertSuccessful();

    Notification::assertSentOnDemand(AppHealthAlertDigestNotification::class);
});

test('digest command creates notification history record', function () {
    Notification::fake();

    p10iApp([
        'health_notifications_enabled' => 'true',
        'health_notification_emails' => 'ops@example.com',
        'health_notification_digest_enabled' => 'true',
    ]);

    $this->artisan('api-health:send-digest')
        ->assertSuccessful();

    $record = AppHealthAlertNotification::where('status', 'sent')->first();
    expect($record)->not->toBeNull();
    expect($record->payload['notification_type'])->toBe('digest');
    expect($record->payload['frequency'])->toBe('daily');
});

test('digest command prevents duplicate sends for same period', function () {
    Notification::fake();

    $app = p10iApp([
        'health_notifications_enabled' => 'true',
        'health_notification_emails' => 'ops@example.com',
        'health_notification_digest_enabled' => 'true',
    ]);

    // Simulate already-sent digest in this period
    AppHealthAlertNotification::create([
        'app_health_alert_id' => null,
        'studio_app_id' => $app->id,
        'channel' => 'email',
        'recipient' => 'ops@example.com',
        'status' => 'sent',
        'sent_at' => now()->subMinutes(5),
        'payload' => [
            'notification_type' => 'digest',
            'frequency' => 'daily',
        ],
    ]);

    $this->artisan('api-health:send-digest')
        ->assertSuccessful();

    // Should not send another one
    $sentCount = AppHealthAlertNotification::where('status', 'sent')->count();
    expect($sentCount)->toBe(1); // Only the original
});

test('digest command with --force bypasses duplicate check', function () {
    Notification::fake();

    $app = p10iApp([
        'health_notifications_enabled' => 'true',
        'health_notification_emails' => 'ops@example.com',
        'health_notification_digest_enabled' => 'true',
    ]);

    // Simulate already-sent digest
    AppHealthAlertNotification::create([
        'app_health_alert_id' => null,
        'studio_app_id' => $app->id,
        'channel' => 'email',
        'recipient' => 'ops@example.com',
        'status' => 'sent',
        'sent_at' => now()->subMinutes(5),
        'payload' => ['notification_type' => 'digest', 'frequency' => 'daily'],
    ]);

    $this->artisan('api-health:send-digest --force')
        ->assertSuccessful();

    expect(AppHealthAlertNotification::where('status', 'sent')->count())->toBe(2);
});

test('digest command uses hourly window for hourly frequency', function () {
    Notification::fake();

    $app = p10iApp([
        'health_notifications_enabled' => 'true',
        'health_notification_emails' => 'ops@example.com',
        'health_notification_digest_enabled' => 'true',
        'health_notification_digest_frequency' => 'hourly',
    ]);

    // Alert within the last hour
    p10iAlert($app);

    $this->artisan('api-health:send-digest --frequency=hourly')
        ->assertSuccessful();

    $record = AppHealthAlertNotification::where('status', 'sent')->first();
    expect($record->payload['frequency'])->toBe('hourly');
    expect($record->payload['alert_count'])->toBe(1);
});

test('digest command with invalid frequency returns failure', function () {
    $this->artisan('api-health:send-digest --frequency=weekly')
        ->assertFailed();
});

// ─── Digest notification content ──────────────────────────────────────────────

test('digest notification includes app name in subject', function () {
    Notification::fake();

    $app = p10iApp([
        'health_notifications_enabled' => 'true',
        'health_notification_emails' => 'ops@example.com',
        'health_notification_digest_enabled' => 'true',
    ]);

    $this->artisan('api-health:send-digest')
        ->assertSuccessful();

    Notification::assertSentOnDemand(
        AppHealthAlertDigestNotification::class,
        fn ($n) => str_contains($n->buildSubject(), $app->name)
    );
});

test('digest notification does not contain secrets', function () {
    Notification::fake();

    $app = p10iApp([
        'health_notifications_enabled' => 'true',
        'health_notification_emails' => 'ops@example.com',
        'health_notification_digest_enabled' => 'true',
        'health_webhook_secret' => 'should-not-appear',
    ]);

    $this->artisan('api-health:send-digest')
        ->assertSuccessful();

    $record = AppHealthAlertNotification::where('status', 'sent')->first();
    expect($record)->not->toBeNull();
    $payloadJson = json_encode($record->payload);
    expect($payloadJson)->not->toContain('should-not-appear');
});

test('digest notification includes alert count in payload', function () {
    Notification::fake();

    $app = p10iApp([
        'health_notifications_enabled' => 'true',
        'health_notification_emails' => 'ops@example.com',
        'health_notification_digest_enabled' => 'true',
    ]);

    p10iAlert($app);
    p10iAlert($app);

    $this->artisan('api-health:send-digest')
        ->assertSuccessful();

    $record = AppHealthAlertNotification::where('status', 'sent')->first();
    expect($record->payload['alert_count'])->toBe(2);
});

// ─── Retry command ────────────────────────────────────────────────────────────

test('retry command dry-run sends nothing', function () {
    Notification::fake();
    Http::fake();

    $app = p10iApp();
    $alert = p10iAlert($app);
    AppHealthAlertNotification::factory()->forAlert($alert)->failed()->create([
        'channel' => 'email',
        'recipient' => 'ops@example.com',
    ]);

    $this->artisan('api-health:retry-notifications --dry-run')
        ->assertSuccessful();

    Notification::assertNothingSent();
});

test('retry command retries failed email notifications', function () {
    Notification::fake();

    $app = p10iApp(['health_notification_emails' => 'ops@example.com']);
    $alert = p10iAlert($app);
    $notif = AppHealthAlertNotification::factory()->forAlert($alert)->failed()->create([
        'channel' => 'email',
        'recipient' => 'ops@example.com',
    ]);

    $this->artisan('api-health:retry-notifications')
        ->assertSuccessful();
});

test('retry command shows no notifications when none failed', function () {
    $this->artisan('api-health:retry-notifications')
        ->expectsOutput('No notifications to retry.')
        ->assertSuccessful();
});

// ─── Workspace panel ─────────────────────────────────────────────────────────

test('workspace shows digest status', function () {
    $admin = p10iAdmin();
    $app = p10iApp([
        'health_notifications_enabled' => 'true',
        'health_notification_digest_enabled' => 'true',
        'health_notification_digest_frequency' => 'daily',
    ]);

    $this->actingAs($admin);

    Livewire::test(AppWorkspace::class, ['record' => $app->id])
        ->assertSee('Daily');
});

test('workspace shows webhook status', function () {
    $admin = p10iAdmin();
    $app = p10iApp([
        'health_notifications_enabled' => 'true',
        'health_webhook_notifications_enabled' => 'true',
        'health_webhook_url' => 'https://hooks.example.com/api',
    ]);

    $this->actingAs($admin);

    Livewire::test(AppWorkspace::class, ['record' => $app->id])
        ->assertSee('hooks.example.com');
});

test('workspace does not show webhook secret', function () {
    $admin = p10iAdmin();
    $app = p10iApp([
        'health_notifications_enabled' => 'true',
        'health_webhook_notifications_enabled' => 'true',
        'health_webhook_url' => 'https://hooks.example.com/api',
        'health_webhook_secret' => 'secret-never-shown',
    ]);

    $this->actingAs($admin);

    Livewire::test(AppWorkspace::class, ['record' => $app->id])
        ->assertDontSee('secret-never-shown');
});

test('workspace shows latest digest notification', function () {
    $admin = p10iAdmin();
    $app = p10iApp();

    AppHealthAlertNotification::factory()->digest()->sent()->create([
        'studio_app_id' => $app->id,
        'recipient' => 'digest@example.com',
    ]);

    $this->actingAs($admin);

    Livewire::test(AppWorkspace::class, ['record' => $app->id])
        ->assertSee('digest@example.com');
});

test('workspace shows latest webhook delivery', function () {
    $admin = p10iAdmin();
    $app = p10iApp();
    $alert = p10iAlert($app);

    AppHealthAlertNotification::factory()->webhook()->sent()->forAlert($alert)->create([
        'studio_app_id' => $app->id,
    ]);

    $this->actingAs($admin);

    Livewire::test(AppWorkspace::class, ['record' => $app->id])
        ->assertSee('Latest Webhook');
});

// ─── Filament resource ────────────────────────────────────────────────────────

test('Alert Notifications list shows webhook records', function () {
    $admin = p10iAdmin();
    $app = p10iApp();
    $alert = p10iAlert($app);

    AppHealthAlertNotification::factory()->webhook()->sent()->forAlert($alert)->create([
        'studio_app_id' => $app->id,
        'recipient' => 'hooks.example.com',
    ]);

    $this->actingAs($admin);

    Livewire::test(ListAppHealthAlertNotifications::class)
        ->assertSee('webhook');
});

test('Alert Notifications list shows digest records', function () {
    $admin = p10iAdmin();
    $app = p10iApp();

    AppHealthAlertNotification::factory()->digest()->sent()->create([
        'studio_app_id' => $app->id,
        'recipient' => 'digest@example.com',
    ]);

    $this->actingAs($admin);

    Livewire::test(ListAppHealthAlertNotifications::class)
        ->assertSee('digest@example.com');
});

// ─── Regression: Phase 10H tests not broken ──────────────────────────────────

test('Phase 10H email notifications still work after Phase 10I changes', function () {
    Notification::fake();

    $app = p10iApp([
        'health_notifications_enabled' => 'true',
        'health_notify_critical' => 'true',
        'health_notification_emails' => 'ops@example.com',
        'health_notification_cooldown_minutes' => '0',
    ]);
    $alert = p10iAlert($app, 'critical');

    (new AppHealthAlertNotifier)->notify($alert);

    Notification::assertSentOnDemand(AppHealthAlertTriggeredNotification::class);
    expect(AppHealthAlertNotification::where('channel', 'email')->where('status', 'sent')->count())->toBe(1);
});

test('notification payload notification_type is alert for triggered emails', function () {
    Notification::fake();

    $app = p10iApp([
        'health_notifications_enabled' => 'true',
        'health_notify_critical' => 'true',
        'health_notification_emails' => 'ops@example.com',
        'health_notification_cooldown_minutes' => '0',
    ]);
    $alert = p10iAlert($app, 'critical');

    (new AppHealthAlertNotifier)->notify($alert);

    $record = AppHealthAlertNotification::where('channel', 'email')->first();
    expect($record->payload['notification_type'])->toBe('alert');
});
