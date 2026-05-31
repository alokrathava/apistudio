<?php

use App\Enums\DynamicFieldType;
use App\Enums\StudioAppStatus;
use App\Filament\Resources\StudioApps\Pages\AppWorkspace;
use App\Models\ApiRequestLog;
use App\Models\AppModule;
use App\Models\DynamicEntity;
use App\Models\DynamicField;
use App\Models\StudioApp;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;

uses(RefreshDatabase::class);

function p10eAdminUser(): User
{
    Role::firstOrCreate(['name' => 'super_admin', 'guard_name' => 'web']);
    $user = User::factory()->create();
    $user->assignRole('super_admin');

    return $user;
}

function p10eApp(array $overrides = []): StudioApp
{
    return StudioApp::factory()->create(array_merge([
        'status' => StudioAppStatus::Active,
        'is_enabled' => true,
        'api_namespace' => 'test-api',
    ], $overrides));
}

// ─── Access ───────────────────────────────────────────────────────────────────

test('authorized admin can access workspace with test console', function () {
    $admin = p10eAdminUser();
    $app = p10eApp();

    $this->actingAs($admin);

    Livewire::test(AppWorkspace::class, ['record' => $app->id])
        ->assertOk()
        ->assertSee('API Test Console');
});

test('non-admin cannot access workspace', function () {
    $user = User::factory()->create();
    $app = p10eApp();

    $response = $this->actingAs($user)->get(
        route('filament.admin.resources.studio-apps.workspace', $app)
    );

    $response->assertForbidden();
});

// ─── Endpoint selection ───────────────────────────────────────────────────────

test('testable endpoints include status endpoint', function () {
    $admin = p10eAdminUser();
    $app = p10eApp(['api_namespace' => 'my-ns']);

    $this->actingAs($admin);

    $page = Livewire::test(AppWorkspace::class, ['record' => $app->id]);
    $endpoints = $page->instance()->getTestableEndpoints();

    expect($endpoints)->toHaveKey('status');
    expect($endpoints['status']['method'])->toBe('GET');
    expect($endpoints['status']['path'])->toBe('/api/my-ns/status');
    expect($endpoints['status']['testable'])->toBeTrue();
    expect($endpoints['status']['auth'])->toBeFalse();
});

test('dynamic entity list and create endpoints appear in testable list', function () {
    $admin = p10eAdminUser();
    $app = p10eApp(['api_namespace' => 'visitor-ns']);

    AppModule::factory()->create(['studio_app_id' => $app->id, 'module_key' => 'dynamic_api', 'is_enabled' => true]);
    DynamicEntity::factory()->create([
        'studio_app_id' => $app->id,
        'api_path' => 'visitors',
        'allow_create' => true,
        'allow_delete' => true,
    ]);

    $this->actingAs($admin);

    $page = Livewire::test(AppWorkspace::class, ['record' => $app->id]);
    $endpoints = $page->instance()->getTestableEndpoints();

    expect($endpoints)->toHaveKey('entities.visitors.list');
    expect($endpoints['entities.visitors.list']['testable'])->toBeTrue();

    expect($endpoints)->toHaveKey('entities.visitors.create');
    expect($endpoints['entities.visitors.create']['testable'])->toBeTrue();
});

test('media upload endpoint is marked non-testable as multipart', function () {
    $admin = p10eAdminUser();
    $app = p10eApp();

    AppModule::factory()->create(['studio_app_id' => $app->id, 'module_key' => 'media', 'is_enabled' => true]);

    $this->actingAs($admin);

    $page = Livewire::test(AppWorkspace::class, ['record' => $app->id]);
    $endpoints = $page->instance()->getTestableEndpoints();

    expect($endpoints)->toHaveKey('media.upload');
    expect($endpoints['media.upload']['testable'])->toBeFalse();
    expect($endpoints['media.upload']['multipart'])->toBeTrue();
    expect($endpoints['media.upload']['disabled_reason'])->not->toBeNull();
});

test('DELETE dynamic entity endpoint is marked non-testable due to needing record ID', function () {
    $admin = p10eAdminUser();
    $app = p10eApp();

    AppModule::factory()->create(['studio_app_id' => $app->id, 'module_key' => 'dynamic_api', 'is_enabled' => true]);
    DynamicEntity::factory()->create([
        'studio_app_id' => $app->id,
        'api_path' => 'orders',
        'allow_delete' => true,
    ]);

    $this->actingAs($admin);

    $page = Livewire::test(AppWorkspace::class, ['record' => $app->id]);
    $endpoints = $page->instance()->getTestableEndpoints();

    expect($endpoints)->toHaveKey('entities.orders.delete');
    expect($endpoints['entities.orders.delete']['testable'])->toBeFalse();
    expect($endpoints['entities.orders.delete']['destructive'])->toBeTrue();
    expect($endpoints['entities.orders.delete']['disabled_reason'])->toContain('record ID');
});

test('auth logout endpoint is marked destructive', function () {
    $admin = p10eAdminUser();
    $app = p10eApp();

    AppModule::factory()->create(['studio_app_id' => $app->id, 'module_key' => 'auth', 'is_enabled' => true]);

    $this->actingAs($admin);

    $page = Livewire::test(AppWorkspace::class, ['record' => $app->id]);
    $endpoints = $page->instance()->getTestableEndpoints();

    expect($endpoints)->toHaveKey('auth.logout');
    expect($endpoints['auth.logout']['destructive'])->toBeTrue();
    expect($endpoints['auth.logout']['testable'])->toBeTrue();
});

// ─── Request body prefill ─────────────────────────────────────────────────────

test('selecting dynamic create endpoint prefills request body', function () {
    $admin = p10eAdminUser();
    $app = p10eApp();

    AppModule::factory()->create(['studio_app_id' => $app->id, 'module_key' => 'dynamic_api', 'is_enabled' => true]);

    $entity = DynamicEntity::factory()->create([
        'studio_app_id' => $app->id,
        'api_path' => 'contacts',
        'allow_create' => true,
    ]);

    DynamicField::factory()->create([
        'dynamic_entity_id' => $entity->id,
        'key' => 'email',
        'label' => 'Email',
        'type' => DynamicFieldType::Email,
        'is_required' => true,
    ]);

    $this->actingAs($admin);

    Livewire::test(AppWorkspace::class, ['record' => $app->id])
        ->set('selectedEndpointKey', 'entities.contacts.create')
        ->assertSet('testRequestBody', fn ($body) => str_contains($body, 'user@example.com'));
});

test('selecting visitors entity create endpoint loads smart sample body', function () {
    $admin = p10eAdminUser();
    $app = p10eApp(['api_namespace' => 'visitor-mgmt']);

    AppModule::factory()->create(['studio_app_id' => $app->id, 'module_key' => 'dynamic_api', 'is_enabled' => true]);
    DynamicEntity::factory()->create([
        'studio_app_id' => $app->id,
        'api_path' => 'visitors',
        'allow_create' => true,
    ]);

    $this->actingAs($admin);

    Livewire::test(AppWorkspace::class, ['record' => $app->id])
        ->set('selectedEndpointKey', 'entities.visitors.create')
        ->assertSet('testRequestBody', fn ($body) => str_contains($body, 'Priya Shah'));
});

// ─── Validation before sending ────────────────────────────────────────────────

test('sendTestRequest errors when no endpoint is selected', function () {
    $admin = p10eAdminUser();
    $app = p10eApp();

    $this->actingAs($admin);

    Livewire::test(AppWorkspace::class, ['record' => $app->id])
        ->call('sendTestRequest')
        ->assertSet('testError', fn ($err) => str_contains($err, 'select an endpoint'));
});

test('sendTestRequest errors when auth required but no token provided', function () {
    $admin = p10eAdminUser();
    $app = p10eApp();

    AppModule::factory()->create(['studio_app_id' => $app->id, 'module_key' => 'auth', 'is_enabled' => true]);

    $this->actingAs($admin);

    Livewire::test(AppWorkspace::class, ['record' => $app->id])
        ->set('selectedEndpointKey', 'auth.me')
        ->set('testBearerToken', '')
        ->call('sendTestRequest')
        ->assertSet('testError', fn ($err) => str_contains($err, 'Bearer token'));
});

test('sendTestRequest errors with invalid JSON request body', function () {
    $admin = p10eAdminUser();
    $app = p10eApp();

    AppModule::factory()->create(['studio_app_id' => $app->id, 'module_key' => 'auth', 'is_enabled' => true]);

    $this->actingAs($admin);

    Livewire::test(AppWorkspace::class, ['record' => $app->id])
        ->set('selectedEndpointKey', 'auth.register')
        ->set('testRequestBody', '{ invalid json }')
        ->call('sendTestRequest')
        ->assertSet('testError', fn ($err) => str_contains(strtolower($err), 'json'));
});

test('destructive request is blocked without confirmation checkbox', function () {
    $admin = p10eAdminUser();
    $app = p10eApp();

    AppModule::factory()->create(['studio_app_id' => $app->id, 'module_key' => 'auth', 'is_enabled' => true]);

    $this->actingAs($admin);

    Livewire::test(AppWorkspace::class, ['record' => $app->id])
        ->set('selectedEndpointKey', 'auth.logout')
        ->set('testBearerToken', 'some-token')
        ->set('confirmDestructive', false)
        ->call('sendTestRequest')
        ->assertSet('testError', fn ($err) => $err !== null && strlen($err) > 0);
});

// ─── Request execution ────────────────────────────────────────────────────────

test('sendTestRequest captures response status and body via HTTP fake', function () {
    $admin = p10eAdminUser();
    $app = p10eApp(['api_namespace' => 'faked-api']);

    Http::fake([
        '*/api/faked-api/status' => Http::response(['status' => 'ok'], 200),
    ]);

    $this->actingAs($admin);

    Livewire::test(AppWorkspace::class, ['record' => $app->id])
        ->set('selectedEndpointKey', 'status')
        ->call('sendTestRequest')
        ->assertSet('testWasSent', true)
        ->assertSet('testResponseStatus', 200)
        ->assertSet('testError', null);
});

test('sendTestRequest captures response duration', function () {
    $admin = p10eAdminUser();
    $app = p10eApp(['api_namespace' => 'faked-api']);

    Http::fake([
        '*/api/faked-api/status' => Http::response(['status' => 'ok'], 200),
    ]);

    $this->actingAs($admin);

    $page = Livewire::test(AppWorkspace::class, ['record' => $app->id])
        ->set('selectedEndpointKey', 'status')
        ->call('sendTestRequest');

    expect($page->instance()->testResponseDurationMs)->toBeFloat()->toBeGreaterThanOrEqual(0.0);
});

test('sendTestRequest captures formatted JSON response body', function () {
    $admin = p10eAdminUser();
    $app = p10eApp(['api_namespace' => 'faked-api']);

    Http::fake([
        '*/api/faked-api/status' => Http::response(['status' => 'active', 'app' => 'Test'], 200),
    ]);

    $this->actingAs($admin);

    $page = Livewire::test(AppWorkspace::class, ['record' => $app->id])
        ->set('selectedEndpointKey', 'status')
        ->call('sendTestRequest');

    expect($page->instance()->testResponseBody)->toContain('active');
});

test('sendTestRequest finds matching API log after request', function () {
    $admin = p10eAdminUser();
    $app = p10eApp(['api_namespace' => 'my-ns']);

    Http::fake([
        '*/api/my-ns/status' => Http::response(['status' => 'ok'], 200),
    ]);

    $log = ApiRequestLog::create([
        'studio_app_id' => $app->id,
        'method' => 'GET',
        'path' => '/api/my-ns/status',
        'status_code' => 200,
        'duration_ms' => 42,
        'created_at' => now(),
    ]);

    $this->actingAs($admin);

    $page = Livewire::test(AppWorkspace::class, ['record' => $app->id])
        ->set('selectedEndpointKey', 'status')
        ->call('sendTestRequest');

    expect($page->instance()->testMatchingLogId)->toBe($log->id);
    expect($page->instance()->testMatchingLogStatusCode)->toBe(200);
});

test('sendTestRequest sets testMatchingLogId to null when no log found', function () {
    $admin = p10eAdminUser();
    $app = p10eApp(['api_namespace' => 'my-ns']);

    Http::fake([
        '*/api/my-ns/status' => Http::response(['status' => 'ok'], 200),
    ]);

    $this->actingAs($admin);

    $page = Livewire::test(AppWorkspace::class, ['record' => $app->id])
        ->set('selectedEndpointKey', 'status')
        ->call('sendTestRequest');

    expect($page->instance()->testMatchingLogId)->toBeNull();
});

// ─── Auth behavior ────────────────────────────────────────────────────────────

test('auth-required endpoint includes Authorization header in request', function () {
    $admin = p10eAdminUser();
    $app = p10eApp(['api_namespace' => 'auth-ns']);

    AppModule::factory()->create(['studio_app_id' => $app->id, 'module_key' => 'auth', 'is_enabled' => true]);

    Http::fake(function ($request) {
        expect($request->hasHeader('Authorization'))->toBeTrue();
        expect($request->header('Authorization')[0])->toBe('Bearer my-test-token');

        return Http::response(['user' => 'test'], 200);
    });

    $this->actingAs($admin);

    Livewire::test(AppWorkspace::class, ['record' => $app->id])
        ->set('selectedEndpointKey', 'auth.me')
        ->set('testBearerToken', 'my-test-token')
        ->call('sendTestRequest')
        ->assertSet('testWasSent', true);
});

test('token is not stored in the database', function () {
    $admin = p10eAdminUser();
    $app = p10eApp(['api_namespace' => 'token-ns']);

    AppModule::factory()->create(['studio_app_id' => $app->id, 'module_key' => 'auth', 'is_enabled' => true]);

    Http::fake(['*' => Http::response(['user' => 'test'], 200)]);

    $this->actingAs($admin);

    Livewire::test(AppWorkspace::class, ['record' => $app->id])
        ->set('selectedEndpointKey', 'auth.me')
        ->set('testBearerToken', 'super-secret-token-do-not-store')
        ->call('sendTestRequest');

    $logWithToken = ApiRequestLog::all()
        ->filter(fn ($log) => str_contains(json_encode($log->request_payload), 'super-secret-token-do-not-store'))
        ->isNotEmpty();

    expect($logWithToken)->toBeFalse();
});

// ─── Endpoint reset behavior ──────────────────────────────────────────────────

test('changing endpoint resets previous response state', function () {
    $admin = p10eAdminUser();
    $app = p10eApp(['api_namespace' => 'reset-ns']);

    Http::fake([
        '*/api/reset-ns/status' => Http::response(['status' => 'ok'], 200),
    ]);

    $this->actingAs($admin);

    $page = Livewire::test(AppWorkspace::class, ['record' => $app->id])
        ->set('selectedEndpointKey', 'status')
        ->call('sendTestRequest');

    expect($page->instance()->testResponseStatus)->toBe(200);

    $page->set('selectedEndpointKey', '');

    expect($page->instance()->testResponseStatus)->toBeNull();
    expect($page->instance()->testWasSent)->toBeFalse();
    expect($page->instance()->testError)->toBeNull();
});

// ─── Visitor Management examples ──────────────────────────────────────────────

test('visitor management create visitor endpoint is testable with smart body', function () {
    $admin = p10eAdminUser();
    $app = p10eApp(['api_namespace' => 'visitor-management']);

    AppModule::factory()->create(['studio_app_id' => $app->id, 'module_key' => 'dynamic_api', 'is_enabled' => true]);
    DynamicEntity::factory()->create([
        'studio_app_id' => $app->id,
        'api_path' => 'visitors',
        'allow_create' => true,
        'is_public' => false,
    ]);
    DynamicEntity::factory()->create([
        'studio_app_id' => $app->id,
        'api_path' => 'visits',
        'allow_create' => true,
        'is_public' => false,
    ]);

    $this->actingAs($admin);

    $page = Livewire::test(AppWorkspace::class, ['record' => $app->id]);
    $endpoints = $page->instance()->getTestableEndpoints();

    expect($endpoints)->toHaveKey('entities.visitors.create');
    expect($endpoints['entities.visitors.create']['testable'])->toBeTrue();

    expect($endpoints)->toHaveKey('entities.visits.create');
    expect($endpoints['entities.visits.create']['testable'])->toBeTrue();

    expect($endpoints['entities.visitors.create']['body'])->toContain('Priya Shah');
});

// ─── UI visibility ────────────────────────────────────────────────────────────

test('test console section is visible in workspace blade', function () {
    $admin = p10eAdminUser();
    $app = p10eApp();

    $this->actingAs($admin);

    Livewire::test(AppWorkspace::class, ['record' => $app->id])
        ->assertSee('API Test Console')
        ->assertSee('Send a safe test request');
});

test('test console shows placeholder text before endpoint is selected', function () {
    $admin = p10eAdminUser();
    $app = p10eApp();

    $this->actingAs($admin);

    Livewire::test(AppWorkspace::class, ['record' => $app->id])
        ->assertSee('Select an endpoint');
});
