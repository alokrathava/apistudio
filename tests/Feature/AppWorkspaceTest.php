<?php

use App\Enums\StudioAppStatus;
use App\Filament\Resources\StudioApps\Pages\AppWorkspace;
use App\Models\AppKey;
use App\Models\AppModule;
use App\Models\AppSetting;
use App\Models\AppUserMembership;
use App\Models\DynamicEntity;
use App\Models\DynamicField;
use App\Models\StudioApp;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;

uses(RefreshDatabase::class);

function adminUser(): User
{
    Role::firstOrCreate(['name' => 'super_admin', 'guard_name' => 'web']);

    $user = User::factory()->create();
    $user->assignRole('super_admin');

    return $user;
}

function activeApp(array $overrides = []): StudioApp
{
    return StudioApp::factory()->create(array_merge([
        'status' => StudioAppStatus::Active,
        'is_enabled' => true,
    ], $overrides));
}

// ─── Access ───────────────────────────────────────────────────────────────────

test('authenticated admin can access App Workspace', function () {
    $admin = adminUser();
    $app = activeApp();

    $this->actingAs($admin);

    Livewire::test(AppWorkspace::class, ['record' => $app->id])
        ->assertOk();
});

test('unauthenticated user cannot access App Workspace', function () {
    $app = activeApp();

    $response = $this->get(route('filament.admin.resources.studio-apps.workspace', $app));

    $response->assertRedirect();
});

// ─── Workspace header ─────────────────────────────────────────────────────────

test('workspace displays app name', function () {
    $admin = adminUser();
    $app = activeApp(['name' => 'My SaaS App']);

    $this->actingAs($admin);

    Livewire::test(AppWorkspace::class, ['record' => $app->id])
        ->assertSee('My SaaS App');
});

test('workspace displays base API URL', function () {
    $admin = adminUser();
    $app = activeApp(['api_namespace' => 'my-app-ns']);

    $this->actingAs($admin);

    Livewire::test(AppWorkspace::class, ['record' => $app->id])
        ->assertSee('/api/my-app-ns');
});

test('workspace title includes app name', function () {
    $admin = adminUser();
    $app = activeApp(['name' => 'Commerce API']);

    $this->actingAs($admin);

    $page = Livewire::test(AppWorkspace::class, ['record' => $app->id]);

    expect($page->instance()->getTitle())->toContain('Commerce API');
    expect($page->instance()->getTitle())->toContain('Workspace');
});

// ─── Readiness checklist ──────────────────────────────────────────────────────

test('inactive app shows incomplete readiness', function () {
    $admin = adminUser();
    $app = StudioApp::factory()->create([
        'status' => StudioAppStatus::Inactive,
        'is_enabled' => false,
    ]);

    $this->actingAs($admin);

    $page = Livewire::test(AppWorkspace::class, ['record' => $app->id]);
    $state = $page->instance()->getReadinessState();

    expect($state)->toBe('incomplete');
});

test('workspace displays readiness checklist', function () {
    $admin = adminUser();
    $app = activeApp();

    $this->actingAs($admin);

    Livewire::test(AppWorkspace::class, ['record' => $app->id])
        ->assertSee('Readiness Checklist');
});

test('active enabled app with features and key shows improved readiness', function () {
    $admin = adminUser();
    $app = activeApp();

    AppModule::factory()->create(['studio_app_id' => $app->id, 'module_key' => 'auth', 'is_enabled' => true]);

    AppKey::factory()->create([
        'studio_app_id' => $app->id,
        'revoked_at' => null,
        'expires_at' => null,
    ]);

    AppUserMembership::factory()->create([
        'studio_app_id' => $app->id,
        'status' => 'active',
    ]);

    $this->actingAs($admin);

    $page = Livewire::test(AppWorkspace::class, ['record' => $app->id]);
    $checklist = $page->instance()->getReadinessChecklist();

    $statusMap = collect($checklist)->pluck('status', 'label');

    expect($statusMap['App is active'])->toBe('complete');
    expect($statusMap['App is enabled'])->toBe('complete');
    expect($statusMap['At least one feature enabled'])->toBe('complete');
    expect($statusMap['API Key exists'])->toBe('complete');
});

test('dynamic_api enabled with no entity shows needs_setup', function () {
    $admin = adminUser();
    $app = activeApp();

    AppModule::factory()->create(['studio_app_id' => $app->id, 'module_key' => 'dynamic_api', 'is_enabled' => true]);

    $this->actingAs($admin);

    $page = Livewire::test(AppWorkspace::class, ['record' => $app->id]);
    $checklist = $page->instance()->getReadinessChecklist();
    $dynamicItem = collect($checklist)->firstWhere('label', 'Dynamic API ready');

    expect($dynamicItem['status'])->toBe('needs_setup');
    expect($dynamicItem['detail'])->toContain('Create a Data Model');
});

test('media module enabled with no collection shows needs_setup', function () {
    $admin = adminUser();
    $app = activeApp();

    AppModule::factory()->create(['studio_app_id' => $app->id, 'module_key' => 'media', 'is_enabled' => true]);

    $this->actingAs($admin);

    $page = Livewire::test(AppWorkspace::class, ['record' => $app->id]);
    $checklist = $page->instance()->getReadinessChecklist();
    $item = collect($checklist)->firstWhere('label', 'Media ready');

    expect($item['status'])->toBe('needs_setup');
});

test('devices module enabled with no device type shows needs_setup', function () {
    $admin = adminUser();
    $app = activeApp();

    AppModule::factory()->create(['studio_app_id' => $app->id, 'module_key' => 'devices', 'is_enabled' => true]);

    $this->actingAs($admin);

    $page = Livewire::test(AppWorkspace::class, ['record' => $app->id]);
    $checklist = $page->instance()->getReadinessChecklist();
    $item = collect($checklist)->firstWhere('label', 'Devices ready');

    expect($item['status'])->toBe('needs_setup');
});

// ─── Endpoint preview ─────────────────────────────────────────────────────────

test('workspace displays endpoint preview section', function () {
    $admin = adminUser();
    $app = activeApp();

    $this->actingAs($admin);

    Livewire::test(AppWorkspace::class, ['record' => $app->id])
        ->assertSee('API Endpoints');
});

test('core status endpoint is always shown', function () {
    $admin = adminUser();
    $app = activeApp(['api_namespace' => 'test-ns']);

    $this->actingAs($admin);

    $page = Livewire::test(AppWorkspace::class, ['record' => $app->id]);
    $groups = $page->instance()->getEndpointGroups();
    $core = collect($groups)->firstWhere('group', 'Core');

    expect($core)->not->toBeNull();
    expect($core['endpoints'][0]['path'])->toBe('/api/test-ns/status');
});

test('auth endpoints appear when auth module is enabled', function () {
    $admin = adminUser();
    $app = activeApp(['api_namespace' => 'my-app']);

    AppModule::factory()->create(['studio_app_id' => $app->id, 'module_key' => 'auth', 'is_enabled' => true]);

    $this->actingAs($admin);

    $page = Livewire::test(AppWorkspace::class, ['record' => $app->id]);
    $groups = $page->instance()->getEndpointGroups();
    $authGroup = collect($groups)->firstWhere('group', 'Auth');

    expect($authGroup)->not->toBeNull();
    $paths = collect($authGroup['endpoints'])->pluck('path');
    expect($paths)->toContain('/api/my-app/auth/register');
    expect($paths)->toContain('/api/my-app/auth/login');
});

test('dynamic entity endpoints include correct api_path', function () {
    $admin = adminUser();
    $app = activeApp(['api_namespace' => 'my-ns']);

    AppModule::factory()->create(['studio_app_id' => $app->id, 'module_key' => 'dynamic_api', 'is_enabled' => true]);

    DynamicEntity::factory()->create([
        'studio_app_id' => $app->id,
        'api_path' => 'visitors',
        'allow_create' => true,
        'allow_read' => true,
        'allow_update' => true,
        'allow_delete' => true,
    ]);

    $this->actingAs($admin);

    $page = Livewire::test(AppWorkspace::class, ['record' => $app->id]);
    $groups = $page->instance()->getEndpointGroups();
    $dynamicGroup = collect($groups)->firstWhere('group', 'Dynamic API');
    $paths = collect($dynamicGroup['endpoints'])->pluck('path');

    expect($paths)->toContain('/api/my-ns/entities/visitors');
    expect($paths)->toContain('/api/my-ns/entities/visitors/{record}');
});

test('endpoint paths include the app api_namespace', function () {
    $admin = adminUser();
    $app = activeApp(['api_namespace' => 'visitor-mgmt']);

    AppModule::factory()->create(['studio_app_id' => $app->id, 'module_key' => 'settings', 'is_enabled' => true]);

    $this->actingAs($admin);

    $page = Livewire::test(AppWorkspace::class, ['record' => $app->id]);
    $groups = $page->instance()->getEndpointGroups();

    $allPaths = collect($groups)->flatMap(fn ($g) => collect($g['endpoints'])->pluck('path'));

    expect($allPaths->every(fn ($path) => str_contains($path, 'visitor-mgmt')))->toBeTrue();
});

// ─── Generated API docs ───────────────────────────────────────────────────────

test('workspace displays API documentation section', function () {
    $admin = adminUser();
    $app = activeApp();

    $this->actingAs($admin);

    Livewire::test(AppWorkspace::class, ['record' => $app->id])
        ->assertSee('API Documentation');
});

test('dynamic entity appears in generated API docs', function () {
    $admin = adminUser();
    $app = activeApp();

    AppModule::factory()->create(['studio_app_id' => $app->id, 'module_key' => 'dynamic_api', 'is_enabled' => true]);

    DynamicEntity::factory()->create([
        'studio_app_id' => $app->id,
        'name' => 'Visitors',
        'api_path' => 'visitors',
    ]);

    $this->actingAs($admin);

    $page = Livewire::test(AppWorkspace::class, ['record' => $app->id]);
    $sections = $page->instance()->getApiDocSections();
    $titles = collect($sections)->pluck('title');

    expect($titles)->toContain('Data Model: Visitors');
});

test('dynamic fields appear in generated API docs', function () {
    $admin = adminUser();
    $app = activeApp();

    AppModule::factory()->create(['studio_app_id' => $app->id, 'module_key' => 'dynamic_api', 'is_enabled' => true]);

    $entity = DynamicEntity::factory()->create([
        'studio_app_id' => $app->id,
        'name' => 'Visitors',
        'api_path' => 'visitors',
    ]);

    DynamicField::factory()->create([
        'dynamic_entity_id' => $entity->id,
        'key' => 'full_name',
        'label' => 'Full Name',
        'is_required' => true,
    ]);

    $this->actingAs($admin);

    $page = Livewire::test(AppWorkspace::class, ['record' => $app->id]);
    $sections = $page->instance()->getApiDocSections();
    $visitorSection = collect($sections)->firstWhere('title', 'Data Model: Visitors');

    expect($visitorSection['content'])->toContain('full_name');
    expect($visitorSection['content'])->toContain('Full Name');
});

test('example payload includes required fields in generated docs', function () {
    $admin = adminUser();
    $app = activeApp();

    AppModule::factory()->create(['studio_app_id' => $app->id, 'module_key' => 'dynamic_api', 'is_enabled' => true]);

    $entity = DynamicEntity::factory()->create([
        'studio_app_id' => $app->id,
        'name' => 'Contacts',
        'api_path' => 'contacts',
        'allow_create' => true,
    ]);

    DynamicField::factory()->create([
        'dynamic_entity_id' => $entity->id,
        'key' => 'email',
        'label' => 'Email',
        'is_required' => true,
    ]);

    DynamicField::factory()->create([
        'dynamic_entity_id' => $entity->id,
        'key' => 'notes',
        'label' => 'Notes',
        'is_required' => false,
    ]);

    $this->actingAs($admin);

    $page = Livewire::test(AppWorkspace::class, ['record' => $app->id]);
    $sections = $page->instance()->getApiDocSections();
    $section = collect($sections)->firstWhere('title', 'Data Model: Contacts');

    expect($section['content'])->toContain('email');
    expect($section['content'])->toContain('Example create request');
});

// ─── Next step panel ──────────────────────────────────────────────────────────

test('next step recommends enabling features when none exist', function () {
    $admin = adminUser();
    $app = activeApp();

    $this->actingAs($admin);

    $page = Livewire::test(AppWorkspace::class, ['record' => $app->id]);
    $nextStep = $page->instance()->getNextStep();

    expect($nextStep)->toContain('feature');
});

test('next step recommends creating API key when features exist but no keys', function () {
    $admin = adminUser();
    $app = activeApp();

    AppModule::factory()->create(['studio_app_id' => $app->id, 'module_key' => 'auth', 'is_enabled' => true]);

    $this->actingAs($admin);

    $page = Livewire::test(AppWorkspace::class, ['record' => $app->id]);
    $nextStep = $page->instance()->getNextStep();

    expect($nextStep)->toContain('API Key');
});

test('ready app next step references testing or API Docs', function () {
    $admin = adminUser();
    $app = activeApp(['api_namespace' => 'finished-app']);

    AppModule::factory()->create(['studio_app_id' => $app->id, 'module_key' => 'auth', 'is_enabled' => true]);
    AppKey::factory()->create(['studio_app_id' => $app->id, 'revoked_at' => null, 'expires_at' => null]);
    AppUserMembership::factory()->create(['studio_app_id' => $app->id, 'status' => 'active']);

    $app->apiRequestLogs()->create([
        'method' => 'GET',
        'path' => '/api/finished-app/status',
        'status_code' => 200,
        'created_at' => now(),
    ]);

    $this->actingAs($admin);

    $page = Livewire::test(AppWorkspace::class, ['record' => $app->id]);
    $nextStep = $page->instance()->getNextStep();

    expect($nextStep)->toContain('ready');
});

// ─── Overview cards ───────────────────────────────────────────────────────────

test('workspace displays correct counts for overview cards', function () {
    $admin = adminUser();
    $app = activeApp();

    AppModule::factory()->count(2)->create(['studio_app_id' => $app->id, 'is_enabled' => true]);
    AppKey::factory()->count(3)->create(['studio_app_id' => $app->id, 'revoked_at' => null, 'expires_at' => null]);
    AppSetting::factory()->count(5)->create(['studio_app_id' => $app->id]);

    $this->actingAs($admin);

    $page = Livewire::test(AppWorkspace::class, ['record' => $app->id]);

    expect($page->instance()->getEnabledFeaturesCount())->toBe(2);
    expect($page->instance()->getApiKeysCount())->toBe(3);
    expect($page->instance()->getSettingsCount())->toBe(5);
});

// ─── Route registration ───────────────────────────────────────────────────────

test('workspace route is registered for StudioApp resource', function () {
    $routes = collect(Route::getRoutes()->getRoutesByName());

    expect($routes->keys()->contains('filament.admin.resources.studio-apps.workspace'))->toBeTrue();
});
