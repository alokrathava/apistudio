<?php

use App\Enums\StudioAppStatus;
use App\Filament\Resources\AppHealthAlerts\Pages\ListAppHealthAlerts;
use App\Filament\Resources\AppHealthAlerts\Pages\ViewAppHealthAlert;
use App\Filament\Resources\StudioApps\Pages\AppWorkspace;
use App\Models\ApiRequestLog;
use App\Models\AppHealthAlert;
use App\Models\AppSetting;
use App\Models\StudioApp;
use App\Models\User;
use App\Services\Health\AppHealthEvaluator;
use App\Services\Health\AppHealthThresholds;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;

uses(RefreshDatabase::class);

// ─── Helpers ──────────────────────────────────────────────────────────────────

function p10gAdmin(): User
{
    Role::firstOrCreate(['name' => 'super_admin', 'guard_name' => 'web']);
    $user = User::factory()->create();
    $user->assignRole('super_admin');

    return $user;
}

function p10gApp(array $overrides = []): StudioApp
{
    return StudioApp::factory()->create(array_merge([
        'status' => StudioAppStatus::Active,
        'is_enabled' => true,
        'api_namespace' => 'health-alert-test',
    ], $overrides));
}

function p10gLog(StudioApp $app, array $attrs): ApiRequestLog
{
    return ApiRequestLog::factory()->create(array_merge([
        'studio_app_id' => $app->id,
        'created_at' => now(),
    ], $attrs));
}

// ─── Model: AppHealthAlert ────────────────────────────────────────────────────

test('AppHealthAlert can be created with required fields', function () {
    $app = p10gApp();
    $alert = AppHealthAlert::factory()->create([
        'studio_app_id' => $app->id,
        'level' => 'critical',
        'status' => 'open',
        'type' => 'high_error_rate',
        'title' => 'Critical error rate: 25%',
        'triggered_at' => now(),
    ]);

    expect($alert->exists)->toBeTrue();
    expect($alert->level)->toBe('critical');
    expect($alert->status)->toBe('open');
});

test('AppHealthAlert belongs to StudioApp', function () {
    $app = p10gApp();
    $alert = AppHealthAlert::factory()->create(['studio_app_id' => $app->id]);

    expect($alert->studioApp->id)->toBe($app->id);
});

test('metrics cast works correctly', function () {
    $app = p10gApp();
    $alert = AppHealthAlert::factory()->create([
        'studio_app_id' => $app->id,
        'metrics' => ['total' => 100, 'error_rate' => 25.0],
    ]);

    $fresh = AppHealthAlert::find($alert->id);
    expect($fresh->metrics)->toBeArray();
    expect($fresh->metrics['total'])->toBe(100);
});

test('isWarning returns true for warning level', function () {
    $app = p10gApp();
    $alert = AppHealthAlert::factory()->warning()->create(['studio_app_id' => $app->id]);
    expect($alert->isWarning())->toBeTrue();
    expect($alert->isCritical())->toBeFalse();
});

test('isCritical returns true for critical level', function () {
    $app = p10gApp();
    $alert = AppHealthAlert::factory()->critical()->create(['studio_app_id' => $app->id]);
    expect($alert->isCritical())->toBeTrue();
    expect($alert->isWarning())->toBeFalse();
});

test('isOpen returns true for open status', function () {
    $app = p10gApp();
    $alert = AppHealthAlert::factory()->open()->create(['studio_app_id' => $app->id]);
    expect($alert->isOpen())->toBeTrue();
    expect($alert->isAcknowledged())->toBeFalse();
    expect($alert->isResolved())->toBeFalse();
});

test('acknowledge sets status, acknowledged_at, and user', function () {
    $app = p10gApp();
    $user = User::factory()->create();
    $alert = AppHealthAlert::factory()->open()->create(['studio_app_id' => $app->id]);

    $alert->acknowledge($user);
    $alert->refresh();

    expect($alert->status)->toBe('acknowledged');
    expect($alert->acknowledged_at)->not->toBeNull();
    expect($alert->acknowledged_by_user_id)->toBe($user->id);
    expect($alert->isAcknowledged())->toBeTrue();
});

test('resolve sets status, resolved_at, and user', function () {
    $app = p10gApp();
    $user = User::factory()->create();
    $alert = AppHealthAlert::factory()->open()->create(['studio_app_id' => $app->id]);

    $alert->resolve($user);
    $alert->refresh();

    expect($alert->status)->toBe('resolved');
    expect($alert->resolved_at)->not->toBeNull();
    expect($alert->resolved_by_user_id)->toBe($user->id);
    expect($alert->isResolved())->toBeTrue();
});

test('StudioApp hasMany appHealthAlerts', function () {
    $app = p10gApp();
    AppHealthAlert::factory()->count(3)->create(['studio_app_id' => $app->id]);

    expect($app->appHealthAlerts()->count())->toBe(3);
});

// ─── AppHealthThresholds ──────────────────────────────────────────────────────

test('default thresholds returned when no app settings exist', function () {
    $app = p10gApp();
    $thresholds = AppHealthThresholds::for($app);

    expect($thresholds->warningErrorRatePercent())->toBe(5.0);
    expect($thresholds->criticalErrorRatePercent())->toBe(15.0);
    expect($thresholds->warningAvgDurationMs())->toBe(1000.0);
    expect($thresholds->criticalAvgDurationMs())->toBe(2500.0);
    expect($thresholds->warning5xxRatePercent())->toBe(1.0);
    expect($thresholds->critical5xxRatePercent())->toBe(5.0);
    expect($thresholds->minimumRequestsForAlert())->toBe(5);
    expect($thresholds->alertWindowMinutes())->toBe(60);
    expect($thresholds->alertsEnabled())->toBeTrue();
});

test('app settings override default thresholds', function () {
    $app = p10gApp();

    AppSetting::factory()->create([
        'studio_app_id' => $app->id,
        'key' => 'health_warning_error_rate_percent',
        'value' => '10',
    ]);
    AppSetting::factory()->create([
        'studio_app_id' => $app->id,
        'key' => 'health_critical_error_rate_percent',
        'value' => '25',
    ]);
    AppSetting::factory()->create([
        'studio_app_id' => $app->id,
        'key' => 'health_minimum_requests_for_alert',
        'value' => '20',
    ]);
    AppSetting::factory()->create([
        'studio_app_id' => $app->id,
        'key' => 'health_alerts_enabled',
        'value' => 'false',
    ]);

    $app->load('appSettings');
    $thresholds = AppHealthThresholds::for($app);

    expect($thresholds->warningErrorRatePercent())->toBe(10.0);
    expect($thresholds->criticalErrorRatePercent())->toBe(25.0);
    expect($thresholds->minimumRequestsForAlert())->toBe(20);
    expect($thresholds->alertsEnabled())->toBeFalse();
});

test('invalid setting values fall back to defaults', function () {
    $app = p10gApp();

    AppSetting::factory()->create([
        'studio_app_id' => $app->id,
        'key' => 'health_warning_error_rate_percent',
        'value' => 'not-a-number',
    ]);

    $app->load('appSettings');
    $thresholds = AppHealthThresholds::for($app);

    expect($thresholds->warningErrorRatePercent())->toBe(5.0);
});

// ─── AppHealthEvaluator ───────────────────────────────────────────────────────

test('healthy metrics produce no alert candidates', function () {
    $app = p10gApp();

    for ($i = 0; $i < 10; $i++) {
        p10gLog($app, ['status_code' => 200, 'duration_ms' => 100]);
    }

    $evaluator = AppHealthEvaluator::for($app);
    expect($evaluator->evaluate())->toBeEmpty();
});

test('high error rate produces critical alert candidate above critical threshold', function () {
    $app = p10gApp();

    // 5 total, 2 errors = 40% → critical (> 15%)
    p10gLog($app, ['status_code' => 200, 'duration_ms' => 100]);
    p10gLog($app, ['status_code' => 200, 'duration_ms' => 100]);
    p10gLog($app, ['status_code' => 200, 'duration_ms' => 100]);
    p10gLog($app, ['status_code' => 422, 'duration_ms' => 50]);
    p10gLog($app, ['status_code' => 422, 'duration_ms' => 50]);

    $evaluator = AppHealthEvaluator::for($app);
    $candidates = $evaluator->evaluate();

    $types = array_column($candidates, 'type');
    expect($types)->toContain('high_error_rate');

    $errorRateCandidate = collect($candidates)->firstWhere('type', 'high_error_rate');
    expect($errorRateCandidate['level'])->toBe('critical');
});

test('high error rate produces warning candidate between warning and critical threshold', function () {
    $app = p10gApp();

    // 10 requests, 1 error = 10% → warning (5-15%)
    for ($i = 0; $i < 9; $i++) {
        p10gLog($app, ['status_code' => 200, 'duration_ms' => 100]);
    }
    p10gLog($app, ['status_code' => 422, 'duration_ms' => 50]);

    $evaluator = AppHealthEvaluator::for($app);
    $candidates = $evaluator->evaluate();

    $errorRateCandidate = collect($candidates)->firstWhere('type', 'high_error_rate');
    expect($errorRateCandidate)->not->toBeNull();
    expect($errorRateCandidate['level'])->toBe('warning');
});

test('high 5xx rate produces critical candidate', function () {
    $app = p10gApp();

    // 10 requests, 1 5xx = 10% server error rate → critical (> 5%)
    for ($i = 0; $i < 9; $i++) {
        p10gLog($app, ['status_code' => 200, 'duration_ms' => 100]);
    }
    p10gLog($app, ['status_code' => 500, 'duration_ms' => 200]);

    $evaluator = AppHealthEvaluator::for($app);
    $candidates = $evaluator->evaluate();

    $fivexxCandidate = collect($candidates)->firstWhere('type', 'high_5xx_rate');
    expect($fivexxCandidate)->not->toBeNull();
    expect($fivexxCandidate['level'])->toBe('critical');
});

test('slow average response produces warning candidate', function () {
    $app = p10gApp();

    for ($i = 0; $i < 5; $i++) {
        p10gLog($app, ['status_code' => 200, 'duration_ms' => 1200]);
    }

    $evaluator = AppHealthEvaluator::for($app);
    $candidates = $evaluator->evaluate();

    $durationCandidate = collect($candidates)->firstWhere('type', 'slow_response_time');
    expect($durationCandidate)->not->toBeNull();
    expect($durationCandidate['level'])->toBe('warning');
});

test('slow average response produces critical candidate above critical threshold', function () {
    $app = p10gApp();

    for ($i = 0; $i < 5; $i++) {
        p10gLog($app, ['status_code' => 200, 'duration_ms' => 3000]);
    }

    $evaluator = AppHealthEvaluator::for($app);
    $candidates = $evaluator->evaluate();

    $durationCandidate = collect($candidates)->firstWhere('type', 'slow_response_time');
    expect($durationCandidate)->not->toBeNull();
    expect($durationCandidate['level'])->toBe('critical');
});

test('minimum requests prevents noisy alerts on low traffic', function () {
    $app = p10gApp();

    // Only 2 requests — below minimum of 5
    p10gLog($app, ['status_code' => 500, 'duration_ms' => 5000]);
    p10gLog($app, ['status_code' => 500, 'duration_ms' => 5000]);

    $evaluator = AppHealthEvaluator::for($app);
    expect($evaluator->evaluate())->toBeEmpty();
});

test('no traffic returns no alert candidates', function () {
    $app = p10gApp();

    $evaluator = AppHealthEvaluator::for($app);
    expect($evaluator->evaluate())->toBeEmpty();
});

// ─── Duplicate alert prevention ───────────────────────────────────────────────

test('evaluateAndPersist avoids duplicate open alerts of same type and level', function () {
    $app = p10gApp();

    // Create an existing open alert of the same type
    AppHealthAlert::factory()->create([
        'studio_app_id' => $app->id,
        'level' => 'warning',
        'status' => 'open',
        'type' => 'high_error_rate',
        'triggered_at' => now(),
    ]);

    // Add enough requests to trigger a warning error rate
    for ($i = 0; $i < 9; $i++) {
        p10gLog($app, ['status_code' => 200, 'duration_ms' => 100]);
    }
    p10gLog($app, ['status_code' => 422, 'duration_ms' => 50]);

    $evaluator = AppHealthEvaluator::for($app);
    $created = $evaluator->evaluateAndPersist();

    // Should not create a duplicate
    expect($created)->toBe(0);
    expect($app->appHealthAlerts()->count())->toBe(1);
});

test('evaluateAndPersist creates new alert if previous was resolved', function () {
    $app = p10gApp();

    // Existing resolved alert (triggered outside alert window)
    AppHealthAlert::factory()->create([
        'studio_app_id' => $app->id,
        'level' => 'warning',
        'status' => 'resolved',
        'type' => 'high_error_rate',
        'triggered_at' => now()->subHours(2),
    ]);

    // Add enough requests to trigger a warning error rate
    for ($i = 0; $i < 9; $i++) {
        p10gLog($app, ['status_code' => 200, 'duration_ms' => 100]);
    }
    p10gLog($app, ['status_code' => 422, 'duration_ms' => 50]);

    $evaluator = AppHealthEvaluator::for($app);
    $created = $evaluator->evaluateAndPersist();

    // Should create a new alert since the previous was resolved
    expect($created)->toBeGreaterThan(0);
    expect($app->appHealthAlerts()->count())->toBeGreaterThan(1);
});

// ─── Artisan command ──────────────────────────────────────────────────────────

test('api-health:evaluate command runs without error', function () {
    $this->artisan('api-health:evaluate')
        ->assertSuccessful();
});

test('api-health:evaluate dry-run creates no alerts', function () {
    $app = p10gApp();

    // Enough to trigger alert
    for ($i = 0; $i < 9; $i++) {
        p10gLog($app, ['status_code' => 200, 'duration_ms' => 100]);
    }
    p10gLog($app, ['status_code' => 422, 'duration_ms' => 50]);

    $this->artisan('api-health:evaluate --dry-run')
        ->assertSuccessful();

    expect(AppHealthAlert::count())->toBe(0);
});

test('api-health:evaluate creates alert for unhealthy app', function () {
    $app = p10gApp();

    // 10 requests, 1 error = 10% error rate → warning
    for ($i = 0; $i < 9; $i++) {
        p10gLog($app, ['status_code' => 200, 'duration_ms' => 100]);
    }
    p10gLog($app, ['status_code' => 422, 'duration_ms' => 50]);

    $this->artisan('api-health:evaluate')
        ->assertSuccessful();

    expect(AppHealthAlert::where('studio_app_id', $app->id)->count())->toBeGreaterThan(0);
});

test('api-health:evaluate skips disabled apps', function () {
    $app = p10gApp(['is_enabled' => false]);

    for ($i = 0; $i < 9; $i++) {
        p10gLog($app, ['status_code' => 200, 'duration_ms' => 100]);
    }
    p10gLog($app, ['status_code' => 422, 'duration_ms' => 50]);

    $this->artisan('api-health:evaluate')
        ->assertSuccessful();

    expect(AppHealthAlert::where('studio_app_id', $app->id)->count())->toBe(0);
});

test('api-health:evaluate can filter by app namespace', function () {
    $app1 = p10gApp(['api_namespace' => 'specific-app-10g']);
    $app2 = p10gApp(['api_namespace' => 'other-app-10g']);

    // Both apps have unhealthy traffic
    for ($i = 0; $i < 9; $i++) {
        p10gLog($app1, ['status_code' => 200, 'duration_ms' => 100]);
        p10gLog($app2, ['status_code' => 200, 'duration_ms' => 100]);
    }
    p10gLog($app1, ['status_code' => 422, 'duration_ms' => 50]);
    p10gLog($app2, ['status_code' => 422, 'duration_ms' => 50]);

    $this->artisan('api-health:evaluate --app=specific-app-10g')
        ->assertSuccessful();

    expect(AppHealthAlert::where('studio_app_id', $app1->id)->count())->toBeGreaterThan(0);
    expect(AppHealthAlert::where('studio_app_id', $app2->id)->count())->toBe(0);
});

test('api-health:evaluate skips app with alerts_enabled=false setting', function () {
    $app = p10gApp(['api_namespace' => 'disabled-alerts-test']);

    AppSetting::factory()->create([
        'studio_app_id' => $app->id,
        'key' => 'health_alerts_enabled',
        'value' => 'false',
    ]);

    for ($i = 0; $i < 9; $i++) {
        p10gLog($app, ['status_code' => 200, 'duration_ms' => 100]);
    }
    p10gLog($app, ['status_code' => 422, 'duration_ms' => 50]);

    $this->artisan('api-health:evaluate')
        ->assertSuccessful();

    expect(AppHealthAlert::where('studio_app_id', $app->id)->count())->toBe(0);
});

// ─── Filament resource ────────────────────────────────────────────────────────

test('Health Alerts resource list is accessible to super_admin', function () {
    $admin = p10gAdmin();
    $this->actingAs($admin);

    Livewire::test(ListAppHealthAlerts::class)
        ->assertOk();
});

test('Health Alerts resource shows alert in list', function () {
    $admin = p10gAdmin();
    $app = p10gApp();

    AppHealthAlert::factory()->critical()->create([
        'studio_app_id' => $app->id,
        'title' => 'Critical error rate test',
        'triggered_at' => now(),
    ]);

    $this->actingAs($admin);

    Livewire::test(ListAppHealthAlerts::class)
        ->assertSee('Critical error rate test');
});

test('Health Alerts resource view page is accessible', function () {
    $admin = p10gAdmin();
    $app = p10gApp();

    $alert = AppHealthAlert::factory()->critical()->create([
        'studio_app_id' => $app->id,
        'triggered_at' => now(),
    ]);

    $this->actingAs($admin);

    Livewire::test(ViewAppHealthAlert::class, ['record' => $alert->id])
        ->assertOk();
});

test('acknowledge action on view page updates alert status', function () {
    $admin = p10gAdmin();
    $app = p10gApp();

    $alert = AppHealthAlert::factory()->open()->create([
        'studio_app_id' => $app->id,
        'triggered_at' => now(),
    ]);

    $this->actingAs($admin);

    Livewire::test(ViewAppHealthAlert::class, ['record' => $alert->id])
        ->callAction('acknowledge');

    $alert->refresh();
    expect($alert->status)->toBe('acknowledged');
    expect($alert->acknowledged_by_user_id)->toBe($admin->id);
});

test('resolve action on view page updates alert status', function () {
    $admin = p10gAdmin();
    $app = p10gApp();

    $alert = AppHealthAlert::factory()->open()->create([
        'studio_app_id' => $app->id,
        'triggered_at' => now(),
    ]);

    $this->actingAs($admin);

    Livewire::test(ViewAppHealthAlert::class, ['record' => $alert->id])
        ->callAction('resolve');

    $alert->refresh();
    expect($alert->status)->toBe('resolved');
    expect($alert->resolved_by_user_id)->toBe($admin->id);
});

// ─── App Workspace alert panel ────────────────────────────────────────────────

test('workspace shows no open health alerts when no alerts exist', function () {
    $admin = p10gAdmin();
    $app = p10gApp();

    $this->actingAs($admin);

    Livewire::test(AppWorkspace::class, ['record' => $app->id])
        ->assertSee('No open health alerts');
});

test('workspace shows open alert title when alerts exist', function () {
    $admin = p10gAdmin();
    $app = p10gApp();

    AppHealthAlert::factory()->critical()->create([
        'studio_app_id' => $app->id,
        'title' => 'Critical error rate detected',
        'triggered_at' => now(),
    ]);

    $this->actingAs($admin);

    Livewire::test(AppWorkspace::class, ['record' => $app->id])
        ->assertSee('Critical error rate detected');
});

test('workspace shows threshold summary section', function () {
    $admin = p10gAdmin();
    $app = p10gApp();

    $this->actingAs($admin);

    Livewire::test(AppWorkspace::class, ['record' => $app->id])
        ->assertSee('Health Thresholds');
});

test('workspace getOpenAlertsCount returns correct count', function () {
    $admin = p10gAdmin();
    $app = p10gApp();

    AppHealthAlert::factory()->open()->create(['studio_app_id' => $app->id, 'triggered_at' => now()]);
    AppHealthAlert::factory()->open()->create(['studio_app_id' => $app->id, 'triggered_at' => now()]);
    AppHealthAlert::factory()->resolved()->create(['studio_app_id' => $app->id, 'triggered_at' => now()]);

    $this->actingAs($admin);

    $page = Livewire::test(AppWorkspace::class, ['record' => $app->id]);
    expect($page->instance()->getOpenAlertsCount())->toBe(2);
});

test('workspace getOpenCriticalAlertsCount is correct', function () {
    $admin = p10gAdmin();
    $app = p10gApp();

    AppHealthAlert::factory()->critical()->open()->create(['studio_app_id' => $app->id, 'triggered_at' => now()]);
    AppHealthAlert::factory()->warning()->open()->create(['studio_app_id' => $app->id, 'triggered_at' => now()]);

    $this->actingAs($admin);

    $page = Livewire::test(AppWorkspace::class, ['record' => $app->id]);
    expect($page->instance()->getOpenCriticalAlertsCount())->toBe(1);
    expect($page->instance()->getOpenWarningAlertsCount())->toBe(1);
});

test('workspace getThresholdSummary returns all default keys', function () {
    $admin = p10gAdmin();
    $app = p10gApp();

    $this->actingAs($admin);

    $page = Livewire::test(AppWorkspace::class, ['record' => $app->id]);
    $summary = $page->instance()->getThresholdSummary();

    expect($summary)->toHaveKeys([
        'warning_error_rate_percent',
        'critical_error_rate_percent',
        'warning_avg_duration_ms',
        'critical_avg_duration_ms',
        'warning_5xx_rate_percent',
        'critical_5xx_rate_percent',
        'minimum_requests_for_alert',
        'alert_window_minutes',
        'alerts_enabled',
    ]);
});

test('workspace acknowledgeAlert method works', function () {
    $admin = p10gAdmin();
    $app = p10gApp();

    $alert = AppHealthAlert::factory()->open()->create([
        'studio_app_id' => $app->id,
        'triggered_at' => now(),
    ]);

    $this->actingAs($admin);

    $page = Livewire::test(AppWorkspace::class, ['record' => $app->id]);
    $page->call('acknowledgeAlert', $alert->id);

    $alert->refresh();
    expect($alert->status)->toBe('acknowledged');
});

test('workspace resolveAlert method works', function () {
    $admin = p10gAdmin();
    $app = p10gApp();

    $alert = AppHealthAlert::factory()->open()->create([
        'studio_app_id' => $app->id,
        'triggered_at' => now(),
    ]);

    $this->actingAs($admin);

    $page = Livewire::test(AppWorkspace::class, ['record' => $app->id]);
    $page->call('resolveAlert', $alert->id);

    $alert->refresh();
    expect($alert->status)->toBe('resolved');
});

// ─── Regression: Phase 10F still passes ──────────────────────────────────────

test('Phase 10F health dashboard still renders with alert panel present', function () {
    $admin = p10gAdmin();
    $app = p10gApp();

    ApiRequestLog::factory()->create([
        'studio_app_id' => $app->id,
        'status_code' => 200,
        'duration_ms' => 100,
        'created_at' => now(),
    ]);

    $this->actingAs($admin);

    Livewire::test(AppWorkspace::class, ['record' => $app->id])
        ->assertSee('API Health')
        ->assertSee('API Health Alerts')
        ->assertSee('Health Thresholds')
        ->assertSee('Readiness Checklist');
});
