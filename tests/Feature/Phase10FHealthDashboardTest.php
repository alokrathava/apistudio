<?php

use App\Enums\StudioAppStatus;
use App\Filament\Resources\StudioApps\Pages\AppWorkspace;
use App\Models\ApiRequestLog;
use App\Models\StudioApp;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;

uses(RefreshDatabase::class);

function p10fAdmin(): User
{
    Role::firstOrCreate(['name' => 'super_admin', 'guard_name' => 'web']);
    $user = User::factory()->create();
    $user->assignRole('super_admin');

    return $user;
}

function p10fApp(array $overrides = []): StudioApp
{
    return StudioApp::factory()->create(array_merge([
        'status' => StudioAppStatus::Active,
        'is_enabled' => true,
        'api_namespace' => 'health-test-api',
    ], $overrides));
}

function makeLog(StudioApp $app, array $attrs): ApiRequestLog
{
    return ApiRequestLog::factory()->create(array_merge([
        'studio_app_id' => $app->id,
        'created_at' => now(),
    ], $attrs));
}

// ─── Access ───────────────────────────────────────────────────────────────────

test('authorized admin can access App Workspace health section', function () {
    $admin = p10fAdmin();
    $app = p10fApp();

    $this->actingAs($admin);

    Livewire::test(AppWorkspace::class, ['record' => $app->id])
        ->assertSee('API Health');
});

test('non-admin cannot access workspace', function () {
    $user = User::factory()->create();
    $app = p10fApp();

    $this->actingAs($user);

    $response = $this->get(route('filament.admin.resources.studio-apps.workspace', $app));

    $response->assertForbidden();
});

// ─── Health state: no traffic ─────────────────────────────────────────────────

test('no logs returns no_traffic health state', function () {
    $admin = p10fAdmin();
    $app = p10fApp();

    $this->actingAs($admin);

    $page = Livewire::test(AppWorkspace::class, ['record' => $app->id]);

    expect($page->instance()->getHealthState())->toBe('no_traffic');
});

test('no traffic shows No Traffic Yet badge', function () {
    $admin = p10fAdmin();
    $app = p10fApp();

    $this->actingAs($admin);

    Livewire::test(AppWorkspace::class, ['record' => $app->id])
        ->assertSee('No Traffic Yet');
});

// ─── Health state: healthy ────────────────────────────────────────────────────

test('low error rate shows healthy state', function () {
    $admin = p10fAdmin();
    $app = p10fApp();

    makeLog($app, ['status_code' => 200, 'duration_ms' => 100]);
    makeLog($app, ['status_code' => 200, 'duration_ms' => 120]);
    makeLog($app, ['status_code' => 201, 'duration_ms' => 90]);
    makeLog($app, ['status_code' => 200, 'duration_ms' => 80]);

    $this->actingAs($admin);

    $page = Livewire::test(AppWorkspace::class, ['record' => $app->id]);
    expect($page->instance()->getHealthState())->toBe('healthy');
});

// ─── Health state: warning ────────────────────────────────────────────────────

test('error rate between 5 and 15 percent shows warning state', function () {
    $admin = p10fAdmin();
    $app = p10fApp();

    // 10 requests, 1 error = 10% → warning
    for ($i = 0; $i < 9; $i++) {
        makeLog($app, ['status_code' => 200, 'duration_ms' => 100]);
    }
    makeLog($app, ['status_code' => 422, 'duration_ms' => 50]);

    $this->actingAs($admin);

    $page = Livewire::test(AppWorkspace::class, ['record' => $app->id]);
    expect($page->instance()->getHealthState())->toBe('warning');
});

test('average duration between 1000 and 2500ms shows warning state', function () {
    $admin = p10fAdmin();
    $app = p10fApp();

    makeLog($app, ['status_code' => 200, 'duration_ms' => 1200]);
    makeLog($app, ['status_code' => 200, 'duration_ms' => 1400]);

    $this->actingAs($admin);

    $page = Livewire::test(AppWorkspace::class, ['record' => $app->id]);
    expect($page->instance()->getHealthState())->toBe('warning');
});

// ─── Health state: critical ───────────────────────────────────────────────────

test('error rate above 15 percent shows critical state', function () {
    $admin = p10fAdmin();
    $app = p10fApp();

    // 4 requests, 1 error = 25% → critical
    for ($i = 0; $i < 3; $i++) {
        makeLog($app, ['status_code' => 200, 'duration_ms' => 100]);
    }
    makeLog($app, ['status_code' => 422, 'duration_ms' => 50]);

    $this->actingAs($admin);

    $page = Livewire::test(AppWorkspace::class, ['record' => $app->id]);
    expect($page->instance()->getHealthState())->toBe('critical');
});

test('5xx rate above 5 percent shows critical state', function () {
    $admin = p10fAdmin();
    $app = p10fApp();

    // 10 requests, 1 5xx = 10% server error rate → critical
    for ($i = 0; $i < 9; $i++) {
        makeLog($app, ['status_code' => 200, 'duration_ms' => 100]);
    }
    makeLog($app, ['status_code' => 500, 'duration_ms' => 300]);

    $this->actingAs($admin);

    $page = Livewire::test(AppWorkspace::class, ['record' => $app->id]);
    expect($page->instance()->getHealthState())->toBe('critical');
});

test('average duration above 2500ms shows critical state', function () {
    $admin = p10fAdmin();
    $app = p10fApp();

    makeLog($app, ['status_code' => 200, 'duration_ms' => 3000]);
    makeLog($app, ['status_code' => 200, 'duration_ms' => 2800]);

    $this->actingAs($admin);

    $page = Livewire::test(AppWorkspace::class, ['record' => $app->id]);
    expect($page->instance()->getHealthState())->toBe('critical');
});

// ─── Health metrics ───────────────────────────────────────────────────────────

test('total request count is correct', function () {
    $admin = p10fAdmin();
    $app = p10fApp();

    makeLog($app, ['status_code' => 200]);
    makeLog($app, ['status_code' => 404]);
    makeLog($app, ['status_code' => 500]);

    $this->actingAs($admin);

    $page = Livewire::test(AppWorkspace::class, ['record' => $app->id]);
    expect($page->instance()->getHealthMetrics()['total'])->toBe(3);
});

test('successful request count is correct', function () {
    $admin = p10fAdmin();
    $app = p10fApp();

    makeLog($app, ['status_code' => 200]);
    makeLog($app, ['status_code' => 201]);
    makeLog($app, ['status_code' => 404]);

    $this->actingAs($admin);

    $page = Livewire::test(AppWorkspace::class, ['record' => $app->id]);
    expect($page->instance()->getHealthMetrics()['successful'])->toBe(2);
});

test('4xx client error count is correct', function () {
    $admin = p10fAdmin();
    $app = p10fApp();

    makeLog($app, ['status_code' => 200]);
    makeLog($app, ['status_code' => 401]);
    makeLog($app, ['status_code' => 422]);

    $this->actingAs($admin);

    $page = Livewire::test(AppWorkspace::class, ['record' => $app->id]);
    expect($page->instance()->getHealthMetrics()['client_errors'])->toBe(2);
});

test('5xx server error count is correct', function () {
    $admin = p10fAdmin();
    $app = p10fApp();

    makeLog($app, ['status_code' => 200]);
    makeLog($app, ['status_code' => 500]);
    makeLog($app, ['status_code' => 503]);

    $this->actingAs($admin);

    $page = Livewire::test(AppWorkspace::class, ['record' => $app->id]);
    expect($page->instance()->getHealthMetrics()['server_errors'])->toBe(2);
});

test('error rate is calculated correctly', function () {
    $admin = p10fAdmin();
    $app = p10fApp();

    // 2 errors out of 4 = 50%
    makeLog($app, ['status_code' => 200]);
    makeLog($app, ['status_code' => 200]);
    makeLog($app, ['status_code' => 422]);
    makeLog($app, ['status_code' => 500]);

    $this->actingAs($admin);

    $page = Livewire::test(AppWorkspace::class, ['record' => $app->id]);
    expect($page->instance()->getHealthMetrics()['error_rate'])->toBe(50.0);
});

test('average duration is calculated correctly', function () {
    $admin = p10fAdmin();
    $app = p10fApp();

    makeLog($app, ['status_code' => 200, 'duration_ms' => 100]);
    makeLog($app, ['status_code' => 200, 'duration_ms' => 200]);
    makeLog($app, ['status_code' => 200, 'duration_ms' => 300]);

    $this->actingAs($admin);

    $page = Livewire::test(AppWorkspace::class, ['record' => $app->id]);
    expect($page->instance()->getHealthMetrics()['avg_duration_ms'])->toBe(200);
});

test('slowest duration is calculated correctly', function () {
    $admin = p10fAdmin();
    $app = p10fApp();

    makeLog($app, ['status_code' => 200, 'duration_ms' => 100]);
    makeLog($app, ['status_code' => 200, 'duration_ms' => 800]);
    makeLog($app, ['status_code' => 200, 'duration_ms' => 500]);

    $this->actingAs($admin);

    $page = Livewire::test(AppWorkspace::class, ['record' => $app->id]);
    expect($page->instance()->getHealthMetrics()['max_duration_ms'])->toBe(800);
});

test('last request time is present when logs exist', function () {
    $admin = p10fAdmin();
    $app = p10fApp();

    makeLog($app, ['status_code' => 200]);

    $this->actingAs($admin);

    $page = Livewire::test(AppWorkspace::class, ['record' => $app->id]);
    expect($page->instance()->getHealthMetrics()['last_request_at'])->not->toBeNull();
});

test('zero metrics returned when no logs exist', function () {
    $admin = p10fAdmin();
    $app = p10fApp();

    $this->actingAs($admin);

    $page = Livewire::test(AppWorkspace::class, ['record' => $app->id]);
    $metrics = $page->instance()->getHealthMetrics();

    expect($metrics['total'])->toBe(0);
    expect($metrics['error_rate'])->toBe(0.0);
    expect($metrics['avg_duration_ms'])->toBeNull();
    expect($metrics['last_request_at'])->toBeNull();
});

// ─── Top failing endpoints ────────────────────────────────────────────────────

test('top failing endpoints includes failing paths', function () {
    $admin = p10fAdmin();
    $app = p10fApp();

    makeLog($app, ['status_code' => 422, 'method' => 'POST', 'path' => '/api/health-test-api/auth/login']);
    makeLog($app, ['status_code' => 422, 'method' => 'POST', 'path' => '/api/health-test-api/auth/login']);
    makeLog($app, ['status_code' => 404, 'method' => 'GET', 'path' => '/api/health-test-api/missing']);
    makeLog($app, ['status_code' => 200, 'method' => 'GET', 'path' => '/api/health-test-api/status']);

    $this->actingAs($admin);

    $page = Livewire::test(AppWorkspace::class, ['record' => $app->id]);
    $failing = $page->instance()->getTopFailingEndpoints();

    $paths = array_column($failing, 'path');
    expect($paths)->toContain('/api/health-test-api/auth/login');
    expect($paths)->toContain('/api/health-test-api/missing');
    expect($paths)->not->toContain('/api/health-test-api/status');
});

test('top failing endpoints orders by error count descending', function () {
    $admin = p10fAdmin();
    $app = p10fApp();

    makeLog($app, ['status_code' => 404, 'method' => 'GET', 'path' => '/api/health-test-api/a']);
    makeLog($app, ['status_code' => 422, 'method' => 'POST', 'path' => '/api/health-test-api/b']);
    makeLog($app, ['status_code' => 422, 'method' => 'POST', 'path' => '/api/health-test-api/b']);
    makeLog($app, ['status_code' => 422, 'method' => 'POST', 'path' => '/api/health-test-api/b']);

    $this->actingAs($admin);

    $page = Livewire::test(AppWorkspace::class, ['record' => $app->id]);
    $failing = $page->instance()->getTopFailingEndpoints();

    expect($failing[0]['path'])->toBe('/api/health-test-api/b');
    expect($failing[0]['error_count'])->toBe(3);
});

// ─── Slowest endpoints ────────────────────────────────────────────────────────

test('slowest endpoints includes slow paths', function () {
    $admin = p10fAdmin();
    $app = p10fApp();

    makeLog($app, ['status_code' => 200, 'method' => 'GET', 'path' => '/api/health-test-api/fast', 'duration_ms' => 50]);
    makeLog($app, ['status_code' => 200, 'method' => 'POST', 'path' => '/api/health-test-api/slow', 'duration_ms' => 3000]);

    $this->actingAs($admin);

    $page = Livewire::test(AppWorkspace::class, ['record' => $app->id]);
    $slowest = $page->instance()->getSlowestEndpoints();

    expect($slowest[0]['path'])->toBe('/api/health-test-api/slow');
});

test('slowest endpoints orders by average duration descending', function () {
    $admin = p10fAdmin();
    $app = p10fApp();

    makeLog($app, ['status_code' => 200, 'method' => 'GET', 'path' => '/api/health-test-api/a', 'duration_ms' => 100]);
    makeLog($app, ['status_code' => 200, 'method' => 'GET', 'path' => '/api/health-test-api/b', 'duration_ms' => 2000]);

    $this->actingAs($admin);

    $page = Livewire::test(AppWorkspace::class, ['record' => $app->id]);
    $slowest = $page->instance()->getSlowestEndpoints();

    expect($slowest[0]['path'])->toBe('/api/health-test-api/b');
    expect($slowest[0]['avg_duration_ms'])->toBe(2000);
});

// ─── Recent critical errors ───────────────────────────────────────────────────

test('recent critical errors includes 5xx logs', function () {
    $admin = p10fAdmin();
    $app = p10fApp();

    makeLog($app, ['status_code' => 200, 'path' => '/api/health-test-api/ok']);
    makeLog($app, ['status_code' => 500, 'path' => '/api/health-test-api/crash', 'error_message' => 'Internal server error.']);

    $this->actingAs($admin);

    $page = Livewire::test(AppWorkspace::class, ['record' => $app->id]);
    $errors = $page->instance()->getRecentCriticalErrors();

    expect($errors)->toHaveCount(1);
    expect($errors->first()->status_code)->toBe(500);
    expect($errors->first()->path)->toBe('/api/health-test-api/crash');
});

test('recent critical errors includes logs with error_message even if not 5xx', function () {
    $admin = p10fAdmin();
    $app = p10fApp();

    makeLog($app, ['status_code' => 422, 'path' => '/api/health-test-api/validate', 'error_message' => 'Validation failed.']);

    $this->actingAs($admin);

    $page = Livewire::test(AppWorkspace::class, ['record' => $app->id]);
    $errors = $page->instance()->getRecentCriticalErrors();

    expect($errors)->toHaveCount(1);
});

test('recent critical errors empty state appears when no critical errors', function () {
    $admin = p10fAdmin();
    $app = p10fApp();

    makeLog($app, ['status_code' => 200, 'error_message' => null]);
    makeLog($app, ['status_code' => 201, 'error_message' => null]);

    $this->actingAs($admin);

    $page = Livewire::test(AppWorkspace::class, ['record' => $app->id]);
    $errors = $page->instance()->getRecentCriticalErrors();

    expect($errors)->toHaveCount(0);

    Livewire::test(AppWorkspace::class, ['record' => $app->id])
        ->assertSee('No critical errors in this time range.');
});

// ─── Time range filter ────────────────────────────────────────────────────────

test('last 24h excludes logs older than 24 hours', function () {
    $admin = p10fAdmin();
    $app = p10fApp();

    makeLog($app, ['status_code' => 200, 'created_at' => now()->subHours(25)]);
    makeLog($app, ['status_code' => 200, 'created_at' => now()->subHours(1)]);

    $this->actingAs($admin);

    $page = Livewire::test(AppWorkspace::class, ['record' => $app->id])
        ->set('healthTimeRange', '24h');

    expect($page->instance()->getHealthMetrics()['total'])->toBe(1);
});

test('last 7 days includes recent logs', function () {
    $admin = p10fAdmin();
    $app = p10fApp();

    makeLog($app, ['status_code' => 200, 'created_at' => now()->subDays(3)]);
    makeLog($app, ['status_code' => 200, 'created_at' => now()->subDays(6)]);
    makeLog($app, ['status_code' => 200, 'created_at' => now()->subDays(8)]);

    $this->actingAs($admin);

    $page = Livewire::test(AppWorkspace::class, ['record' => $app->id])
        ->set('healthTimeRange', '7d');

    expect($page->instance()->getHealthMetrics()['total'])->toBe(2);
});

test('switching time range changes metrics', function () {
    $admin = p10fAdmin();
    $app = p10fApp();

    makeLog($app, ['status_code' => 200, 'created_at' => now()->subHours(2)]);
    makeLog($app, ['status_code' => 200, 'created_at' => now()->subHours(26)]);

    $this->actingAs($admin);

    $page = Livewire::test(AppWorkspace::class, ['record' => $app->id]);

    $page->set('healthTimeRange', '1h');
    expect($page->instance()->getHealthMetrics()['total'])->toBe(0);

    $page->set('healthTimeRange', '7d');
    expect($page->instance()->getHealthMetrics()['total'])->toBe(2);
});

// ─── Status code breakdown ────────────────────────────────────────────────────

test('status code breakdown counts each family correctly', function () {
    $admin = p10fAdmin();
    $app = p10fApp();

    makeLog($app, ['status_code' => 200]);
    makeLog($app, ['status_code' => 201]);
    makeLog($app, ['status_code' => 404]);
    makeLog($app, ['status_code' => 500]);

    $this->actingAs($admin);

    $page = Livewire::test(AppWorkspace::class, ['record' => $app->id]);
    $breakdown = collect($page->instance()->getStatusCodeBreakdown());

    expect($breakdown->firstWhere('label', '2xx Success')['count'])->toBe(2);
    expect($breakdown->firstWhere('label', '4xx Client Error')['count'])->toBe(1);
    expect($breakdown->firstWhere('label', '5xx Server Error')['count'])->toBe(1);
});

// ─── Health recommendation ────────────────────────────────────────────────────

test('healthy state shows positive recommendation', function () {
    $admin = p10fAdmin();
    $app = p10fApp();

    makeLog($app, ['status_code' => 200, 'duration_ms' => 100]);
    makeLog($app, ['status_code' => 200, 'duration_ms' => 120]);

    $this->actingAs($admin);

    $page = Livewire::test(AppWorkspace::class, ['record' => $app->id]);
    expect($page->instance()->getHealthRecommendation())->toContain('healthy');
});

test('no traffic state recommends sending test request', function () {
    $admin = p10fAdmin();
    $app = p10fApp();

    $this->actingAs($admin);

    $page = Livewire::test(AppWorkspace::class, ['record' => $app->id]);
    expect($page->instance()->getHealthRecommendation())->toContain('test request');
});

test('critical state with 5xx recommends inspecting critical errors', function () {
    $admin = p10fAdmin();
    $app = p10fApp();

    // 4 total, 1 5xx = 25% server error rate → critical
    for ($i = 0; $i < 3; $i++) {
        makeLog($app, ['status_code' => 200]);
    }
    makeLog($app, ['status_code' => 500]);

    $this->actingAs($admin);

    $page = Livewire::test(AppWorkspace::class, ['record' => $app->id]);
    expect($page->instance()->getHealthRecommendation())->toContain('server error');
});

// ─── Request trend ────────────────────────────────────────────────────────────

test('request trend returns buckets with correct keys', function () {
    $admin = p10fAdmin();
    $app = p10fApp();

    makeLog($app, ['status_code' => 200, 'created_at' => now()->subHours(1)]);
    makeLog($app, ['status_code' => 200, 'created_at' => now()->subHours(2)]);
    makeLog($app, ['status_code' => 422, 'created_at' => now()->subHours(2)]);

    $this->actingAs($admin);

    $page = Livewire::test(AppWorkspace::class, ['record' => $app->id])
        ->set('healthTimeRange', '24h');

    $trend = $page->instance()->getRequestTrend();
    expect(count($trend))->toBeGreaterThanOrEqual(1);

    foreach ($trend as $bucket) {
        expect($bucket)->toHaveKeys(['bucket', 'total', 'errors']);
        expect($bucket['total'])->toBeGreaterThan(0);
    }
});

// ─── Visitor management guidance ──────────────────────────────────────────────

test('visitor app shows contextual health guidance', function () {
    $admin = p10fAdmin();
    $app = p10fApp(['api_namespace' => 'visitor-management', 'name' => 'Visitor Management App']);

    $this->actingAs($admin);

    $page = Livewire::test(AppWorkspace::class, ['record' => $app->id]);
    $guidance = $page->instance()->getVisitorManagementHealthGuidance();

    expect($guidance)->not->toBeEmpty();
    expect(implode(' ', $guidance))->toContain('visitor');
});

// ─── Regression: existing workspace sections still present ────────────────────

test('existing workspace sections still render correctly with health data', function () {
    $admin = p10fAdmin();
    $app = p10fApp();

    makeLog($app, ['status_code' => 200]);
    makeLog($app, ['status_code' => 500, 'error_message' => 'Server failure.']);

    $this->actingAs($admin);

    Livewire::test(AppWorkspace::class, ['record' => $app->id])
        ->assertSee('API Health')
        ->assertSee('Readiness Checklist')
        ->assertSee('API Endpoints')
        ->assertSee('API Test Console');
});
