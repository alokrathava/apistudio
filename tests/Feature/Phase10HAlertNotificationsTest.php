<?php

use App\Enums\StudioAppStatus;
use App\Filament\Resources\AppHealthAlertNotifications\Pages\ListAppHealthAlertNotifications;
use App\Filament\Resources\AppHealthAlertNotifications\Pages\ViewAppHealthAlertNotification;
use App\Filament\Resources\StudioApps\Pages\AppWorkspace;
use App\Models\ApiRequestLog;
use App\Models\AppHealthAlert;
use App\Models\AppHealthAlertNotification;
use App\Models\AppSetting;
use App\Models\StudioApp;
use App\Models\User;
use App\Notifications\Health\AppHealthAlertTriggeredNotification;
use App\Services\Health\AppHealthAlertNotifier;
use App\Services\Health\AppHealthEvaluator;
use App\Services\Health\AppHealthNotificationSettings;
use Database\Seeders\AdminPermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;

uses(RefreshDatabase::class);

// ─── Helpers ──────────────────────────────────────────────────────────────────

function p10hAdmin(): User
{
    Role::firstOrCreate(['name' => 'super_admin', 'guard_name' => 'web']);
    $user = User::factory()->create();
    $user->assignRole('super_admin');

    return $user;
}

function p10hApp(array $settings = []): StudioApp
{
    $app = StudioApp::factory()->create([
        'status' => StudioAppStatus::Active,
        'is_enabled' => true,
        'api_namespace' => 'health-notif-test-'.uniqid(),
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

function p10hAlert(StudioApp $app, string $level = 'critical', string $type = 'high_error_rate'): AppHealthAlert
{
    return AppHealthAlert::factory()->create([
        'studio_app_id' => $app->id,
        'level' => $level,
        'type' => $type,
        'status' => 'open',
        'triggered_at' => now(),
    ]);
}

function p10hLog(StudioApp $app, array $attrs): ApiRequestLog
{
    return ApiRequestLog::factory()->create(array_merge([
        'studio_app_id' => $app->id,
        'created_at' => now(),
    ], $attrs));
}

// ─── AppHealthAlertNotification model ────────────────────────────────────────

test('AppHealthAlertNotification can be created', function () {
    $app = p10hApp();
    $alert = p10hAlert($app);

    $notif = AppHealthAlertNotification::create([
        'app_health_alert_id' => $alert->id,
        'studio_app_id' => $app->id,
        'channel' => 'email',
        'recipient' => 'ops@example.com',
        'status' => 'pending',
    ]);

    expect($notif->exists)->toBeTrue();
    expect($notif->status)->toBe('pending');
});

test('AppHealthAlertNotification belongs to AppHealthAlert', function () {
    $app = p10hApp();
    $alert = p10hAlert($app);

    $notif = AppHealthAlertNotification::factory()->forAlert($alert)->create();

    expect($notif->appHealthAlert->id)->toBe($alert->id);
});

test('AppHealthAlertNotification belongs to StudioApp', function () {
    $app = p10hApp();
    $alert = p10hAlert($app);

    $notif = AppHealthAlertNotification::factory()->forAlert($alert)->create();

    expect($notif->studioApp->id)->toBe($app->id);
});

test('payload cast works', function () {
    $app = p10hApp();
    $alert = p10hAlert($app);

    $notif = AppHealthAlertNotification::factory()->forAlert($alert)->create([
        'payload' => ['alert_id' => $alert->id, 'level' => 'critical'],
    ]);

    $fresh = AppHealthAlertNotification::find($notif->id);
    expect($fresh->payload)->toBeArray();
    expect($fresh->payload['level'])->toBe('critical');
});

test('markSent sets status and sent_at', function () {
    $app = p10hApp();
    $alert = p10hAlert($app);
    $notif = AppHealthAlertNotification::factory()->forAlert($alert)->create();

    $notif->markSent();

    expect($notif->fresh()->status)->toBe('sent');
    expect($notif->fresh()->sent_at)->not->toBeNull();
});

test('markFailed sets status, failed_at, and error_message', function () {
    $app = p10hApp();
    $alert = p10hAlert($app);
    $notif = AppHealthAlertNotification::factory()->forAlert($alert)->create();

    $notif->markFailed('Connection refused');

    $fresh = $notif->fresh();
    expect($fresh->status)->toBe('failed');
    expect($fresh->failed_at)->not->toBeNull();
    expect($fresh->error_message)->toBe('Connection refused');
});

test('markSkipped sets status and reason', function () {
    $app = p10hApp();
    $alert = p10hAlert($app);
    $notif = AppHealthAlertNotification::factory()->forAlert($alert)->create();

    $notif->markSkipped('Cooldown active');

    $fresh = $notif->fresh();
    expect($fresh->status)->toBe('skipped');
    expect($fresh->error_message)->toBe('Cooldown active');
});

test('AppHealthAlert hasMany notifications', function () {
    $app = p10hApp();
    $alert = p10hAlert($app);

    AppHealthAlertNotification::factory()->forAlert($alert)->create();
    AppHealthAlertNotification::factory()->forAlert($alert)->create();

    expect($alert->notifications()->count())->toBe(2);
});

test('StudioApp hasMany appHealthAlertNotifications', function () {
    $app = p10hApp();
    $alert = p10hAlert($app);

    AppHealthAlertNotification::factory()->forAlert($alert)->create();

    expect($app->appHealthAlertNotifications()->count())->toBe(1);
});

// ─── AppHealthNotificationSettings ───────────────────────────────────────────

test('default notification settings are safe', function () {
    $app = p10hApp();
    $settings = AppHealthNotificationSettings::for($app);

    expect($settings->notificationsEnabled())->toBeFalse();
    expect($settings->notifyWarning())->toBeFalse();
    expect($settings->notifyCritical())->toBeTrue();
    expect($settings->notificationEmails())->toBe([]);
    expect($settings->cooldownMinutes())->toBe(60);
    expect($settings->webhookNotificationsEnabled())->toBeFalse();
});

test('app settings override notification defaults', function () {
    $app = p10hApp([
        'health_notifications_enabled' => 'true',
        'health_notify_warning' => 'true',
        'health_notify_critical' => 'true',
        'health_notification_emails' => 'ops@example.com,dev@example.com',
        'health_notification_cooldown_minutes' => '30',
    ]);

    $settings = AppHealthNotificationSettings::for($app);

    expect($settings->notificationsEnabled())->toBeTrue();
    expect($settings->notifyWarning())->toBeTrue();
    expect($settings->notificationEmails())->toBe(['ops@example.com', 'dev@example.com']);
    expect($settings->cooldownMinutes())->toBe(30);
});

test('invalid emails are ignored', function () {
    $app = p10hApp([
        'health_notification_emails' => 'valid@example.com,not-an-email,also@valid.io',
    ]);

    $emails = AppHealthNotificationSettings::for($app)->notificationEmails();

    expect($emails)->toBe(['valid@example.com', 'also@valid.io']);
});

// ─── Notifier service ─────────────────────────────────────────────────────────

test('notifications disabled prevents notifier from sending', function () {
    Notification::fake();

    $app = p10hApp([
        'health_notifications_enabled' => 'false',
        'health_notification_emails' => 'ops@example.com',
    ]);
    $alert = p10hAlert($app);

    (new AppHealthAlertNotifier)->notify($alert);

    Notification::assertNothingSent();
    expect(AppHealthAlertNotification::count())->toBe(0);
});

test('notifier skips warning when warning notifications disabled', function () {
    Notification::fake();

    $app = p10hApp([
        'health_notifications_enabled' => 'true',
        'health_notify_warning' => 'false',
        'health_notify_critical' => 'true',
        'health_notification_emails' => 'ops@example.com',
    ]);
    $alert = p10hAlert($app, 'warning');

    (new AppHealthAlertNotifier)->notify($alert);

    Notification::assertNothingSent();
    expect(AppHealthAlertNotification::count())->toBe(0);
});

test('notifier sends email for critical alert when configured', function () {
    Notification::fake();

    $app = p10hApp([
        'health_notifications_enabled' => 'true',
        'health_notify_critical' => 'true',
        'health_notification_emails' => 'ops@example.com',
    ]);
    $alert = p10hAlert($app, 'critical');

    (new AppHealthAlertNotifier)->notify($alert);

    Notification::assertSentOnDemand(AppHealthAlertTriggeredNotification::class);
    expect(AppHealthAlertNotification::where('status', 'sent')->count())->toBe(1);
});

test('notifier creates notification history record', function () {
    Notification::fake();

    $app = p10hApp([
        'health_notifications_enabled' => 'true',
        'health_notify_critical' => 'true',
        'health_notification_emails' => 'ops@example.com',
    ]);
    $alert = p10hAlert($app, 'critical');

    (new AppHealthAlertNotifier)->notify($alert);

    $record = AppHealthAlertNotification::first();
    expect($record)->not->toBeNull();
    expect($record->channel)->toBe('email');
    expect($record->recipient)->toBe('ops@example.com');
    expect($record->studio_app_id)->toBe($app->id);
    expect($record->app_health_alert_id)->toBe($alert->id);
});

test('notifier does not include secrets in payload', function () {
    Notification::fake();

    $app = p10hApp([
        'health_notifications_enabled' => 'true',
        'health_notify_critical' => 'true',
        'health_notification_emails' => 'ops@example.com',
        'health_webhook_secret' => 'super-secret-value',
    ]);
    $alert = p10hAlert($app, 'critical');

    (new AppHealthAlertNotifier)->notify($alert);

    $record = AppHealthAlertNotification::first();
    $payloadJson = json_encode($record->payload);
    expect($payloadJson)->not->toContain('super-secret-value');
});

test('notifier respects cooldown and does not resend', function () {
    Notification::fake();

    $app = p10hApp([
        'health_notifications_enabled' => 'true',
        'health_notify_critical' => 'true',
        'health_notification_emails' => 'ops@example.com',
        'health_notification_cooldown_minutes' => '60',
    ]);

    $alert1 = p10hAlert($app, 'critical', 'high_error_rate');
    (new AppHealthAlertNotifier)->notify($alert1);

    $alert2 = p10hAlert($app, 'critical', 'high_error_rate');
    (new AppHealthAlertNotifier)->notify($alert2);

    $sentCount = AppHealthAlertNotification::where('status', 'sent')->count();
    expect($sentCount)->toBe(1);
});

test('notifier sends to multiple recipients', function () {
    Notification::fake();

    $app = p10hApp([
        'health_notifications_enabled' => 'true',
        'health_notify_critical' => 'true',
        'health_notification_emails' => 'ops@example.com,dev@example.com',
        'health_notification_cooldown_minutes' => '0',
    ]);
    $alert = p10hAlert($app, 'critical');

    (new AppHealthAlertNotifier)->notify($alert);

    expect(AppHealthAlertNotification::where('status', 'sent')->count())->toBe(2);
});

// ─── Evaluator integration ────────────────────────────────────────────────────

test('dry-run does not send notifications', function () {
    Notification::fake();

    $app = p10hApp([
        'health_notifications_enabled' => 'true',
        'health_notify_critical' => 'true',
        'health_notification_emails' => 'ops@example.com',
        'health_alerts_enabled' => 'true',
        'health_minimum_requests_for_alert' => '1',
        'health_warning_error_rate_percent' => '5',
        'health_critical_error_rate_percent' => '10',
        'health_warning_5xx_rate_percent' => '1',
        'health_critical_5xx_rate_percent' => '5',
        'health_warning_avg_duration_ms' => '1000',
        'health_critical_avg_duration_ms' => '2500',
        'health_alert_window_minutes' => '60',
    ]);

    for ($i = 0; $i < 5; $i++) {
        p10hLog($app, ['status_code' => 500]);
    }

    AppHealthEvaluator::for($app)->evaluateAndPersist(dryRun: true);

    Notification::assertNothingSent();
    expect(AppHealthAlertNotification::count())->toBe(0);
});

test('new alert triggers notification when configured', function () {
    Notification::fake();

    $app = p10hApp([
        'health_notifications_enabled' => 'true',
        'health_notify_critical' => 'true',
        'health_notification_emails' => 'ops@example.com',
        'health_alerts_enabled' => 'true',
        'health_minimum_requests_for_alert' => '1',
        'health_warning_error_rate_percent' => '5',
        'health_critical_error_rate_percent' => '10',
        'health_warning_5xx_rate_percent' => '1',
        'health_critical_5xx_rate_percent' => '5',
        'health_warning_avg_duration_ms' => '1000',
        'health_critical_avg_duration_ms' => '2500',
        'health_alert_window_minutes' => '60',
    ]);

    for ($i = 0; $i < 8; $i++) {
        p10hLog($app, ['status_code' => 500]);
    }
    for ($i = 0; $i < 2; $i++) {
        p10hLog($app, ['status_code' => 200]);
    }

    $created = AppHealthEvaluator::for($app)->evaluateAndPersist(dryRun: false);

    expect($created)->toBeGreaterThan(0);
    Notification::assertSentOnDemand(AppHealthAlertTriggeredNotification::class);
});

// ─── Filament resource ────────────────────────────────────────────────────────

test('Alert Notifications resource is accessible to admin', function () {
    $admin = p10hAdmin();
    $this->actingAs($admin);

    Livewire::test(ListAppHealthAlertNotifications::class)
        ->assertSuccessful();
});

test('Alert Notifications list shows sent notification', function () {
    $admin = p10hAdmin();
    $app = p10hApp();
    $alert = p10hAlert($app);

    AppHealthAlertNotification::factory()->forAlert($alert)->sent()->create([
        'recipient' => 'ops@example.com',
    ]);

    $this->actingAs($admin);

    Livewire::test(ListAppHealthAlertNotifications::class)
        ->assertSee('ops@example.com');
});

test('Alert Notifications view page renders', function () {
    $admin = p10hAdmin();
    $app = p10hApp();
    $alert = p10hAlert($app);

    $notif = AppHealthAlertNotification::factory()->forAlert($alert)->sent()->create();

    $this->actingAs($admin);

    Livewire::test(ViewAppHealthAlertNotification::class, ['record' => $notif->id])
        ->assertSuccessful();
});

// ─── Workspace notification panel ─────────────────────────────────────────────

test('workspace shows notification panel', function () {
    $admin = p10hAdmin();
    $app = p10hApp();
    $this->actingAs($admin);

    Livewire::test(AppWorkspace::class, ['record' => $app->id])
        ->assertSee('Alert Notifications');
});

test('workspace shows configured recipient emails', function () {
    $admin = p10hAdmin();
    $app = p10hApp([
        'health_notifications_enabled' => 'true',
        'health_notification_emails' => 'ops@example.com',
    ]);

    $this->actingAs($admin);

    Livewire::test(AppWorkspace::class, ['record' => $app->id])
        ->assertSee('ops@example.com');
});

test('workspace shows no recipients message when emails not configured', function () {
    $admin = p10hAdmin();
    $app = p10hApp(['health_notifications_enabled' => 'true']);
    $this->actingAs($admin);

    Livewire::test(AppWorkspace::class, ['record' => $app->id])
        ->assertSee('No recipients configured');
});

test('workspace shows recent notification history', function () {
    $admin = p10hAdmin();
    $app = p10hApp();
    $alert = p10hAlert($app);

    AppHealthAlertNotification::factory()->forAlert($alert)->sent()->create([
        'recipient' => 'history@example.com',
    ]);

    $this->actingAs($admin);

    Livewire::test(AppWorkspace::class, ['record' => $app->id])
        ->assertSee('history@example.com');
});

// ─── Permissions ──────────────────────────────────────────────────────────────

test('viewer can view notification records', function () {
    $this->seed(AdminPermissionSeeder::class);

    $viewer = User::factory()->create();
    $viewer->assignRole('viewer');

    $app = p10hApp();
    $alert = p10hAlert($app);
    $notif = AppHealthAlertNotification::factory()->forAlert($alert)->sent()->create();

    expect($viewer->can('viewAny', AppHealthAlertNotification::class))->toBeTrue();
    expect($viewer->can('view', $notif))->toBeTrue();
});

test('viewer cannot create notification records', function () {
    $this->seed(AdminPermissionSeeder::class);

    $viewer = User::factory()->create();
    $viewer->assignRole('viewer');

    expect($viewer->can('create', AppHealthAlertNotification::class))->toBeFalse();
});

test('viewer cannot update notification records', function () {
    $this->seed(AdminPermissionSeeder::class);

    $viewer = User::factory()->create();
    $viewer->assignRole('viewer');

    $app = p10hApp();
    $alert = p10hAlert($app);
    $notif = AppHealthAlertNotification::factory()->forAlert($alert)->create();

    expect($viewer->can('update', $notif))->toBeFalse();
});
