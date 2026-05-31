<?php

use App\Enums\DynamicFieldType;
use App\Enums\StudioAppStatus;
use App\Filament\Resources\StudioApps\Pages\AppWorkspace;
use App\Models\AppKey;
use App\Models\AppModule;
use App\Models\AppUserMembership;
use App\Models\DynamicEntity;
use App\Models\DynamicField;
use App\Models\StudioApp;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;

uses(RefreshDatabase::class);

function p10dAdminUser(): User
{
    Role::firstOrCreate(['name' => 'super_admin', 'guard_name' => 'web']);
    $user = User::factory()->create();
    $user->assignRole('super_admin');

    return $user;
}

function p10dApp(array $overrides = []): StudioApp
{
    return StudioApp::factory()->create(array_merge([
        'status' => StudioAppStatus::Active,
        'is_enabled' => true,
        'api_namespace' => 'test-api',
    ], $overrides));
}

// ─── cURL generation ──────────────────────────────────────────────────────────

test('workspace displays cURL examples in endpoint preview', function () {
    $admin = p10dAdminUser();
    $app = p10dApp(['api_namespace' => 'my-app']);

    $this->actingAs($admin);

    Livewire::test(AppWorkspace::class, ['record' => $app->id])
        ->assertSee('curl -X GET');
});

test('cURL example uses correct api_namespace', function () {
    $admin = p10dAdminUser();
    $app = p10dApp(['api_namespace' => 'commerce-api']);

    $this->actingAs($admin);

    $page = Livewire::test(AppWorkspace::class, ['record' => $app->id]);
    $groups = $page->instance()->getEndpointGroups();
    $core = collect($groups)->firstWhere('group', 'Core');

    expect($core['endpoints'][0]['curl'])->toContain('commerce-api');
});

test('authenticated endpoint cURL includes Bearer YOUR_TOKEN placeholder', function () {
    $admin = p10dAdminUser();
    $app = p10dApp(['api_namespace' => 'my-ns']);

    AppModule::factory()->create(['studio_app_id' => $app->id, 'module_key' => 'auth', 'is_enabled' => true]);

    $this->actingAs($admin);

    $page = Livewire::test(AppWorkspace::class, ['record' => $app->id]);
    $groups = $page->instance()->getEndpointGroups();
    $authGroup = collect($groups)->firstWhere('group', 'Auth');

    $meCurl = collect($authGroup['endpoints'])->firstWhere('path', '/api/my-ns/auth/me');

    expect($meCurl['curl'])->toContain('YOUR_TOKEN');
    expect($meCurl['auth'])->toBeTrue();
});

test('public endpoint cURL does not include Authorization header', function () {
    $admin = p10dAdminUser();
    $app = p10dApp(['api_namespace' => 'pub-api']);

    $this->actingAs($admin);

    $page = Livewire::test(AppWorkspace::class, ['record' => $app->id]);
    $groups = $page->instance()->getEndpointGroups();
    $core = collect($groups)->firstWhere('group', 'Core');
    $statusEndpoint = $core['endpoints'][0];

    expect($statusEndpoint['curl'])->not->toContain('Authorization');
    expect($statusEndpoint['auth'])->toBeFalse();
});

test('dynamic entity cURL includes entity api_path', function () {
    $admin = p10dAdminUser();
    $app = p10dApp(['api_namespace' => 'visitor-ns']);

    AppModule::factory()->create(['studio_app_id' => $app->id, 'module_key' => 'dynamic_api', 'is_enabled' => true]);
    DynamicEntity::factory()->create([
        'studio_app_id' => $app->id,
        'api_path' => 'visitors',
        'allow_create' => true,
        'allow_read' => true,
    ]);

    $this->actingAs($admin);

    $page = Livewire::test(AppWorkspace::class, ['record' => $app->id]);
    $groups = $page->instance()->getEndpointGroups();
    $dynamicGroup = collect($groups)->firstWhere('group', 'Dynamic API');

    $listEndpoint = collect($dynamicGroup['endpoints'])->firstWhere('path', '/api/visitor-ns/entities/visitors');

    expect($listEndpoint['curl'])->toContain('/entities/visitors');
});

test('POST entity endpoint cURL includes request body', function () {
    $admin = p10dAdminUser();
    $app = p10dApp(['api_namespace' => 'my-ns']);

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

    $page = Livewire::test(AppWorkspace::class, ['record' => $app->id]);
    $groups = $page->instance()->getEndpointGroups();
    $dynamicGroup = collect($groups)->firstWhere('group', 'Dynamic API');

    $createEndpoint = collect($dynamicGroup['endpoints'])
        ->filter(fn ($e) => $e['path'] === '/api/my-ns/entities/contacts' && $e['method'] === 'POST')
        ->first();

    expect($createEndpoint)->not->toBeNull();
    expect($createEndpoint['curl'])->toContain('-d ');
});

// ─── Payload generation ───────────────────────────────────────────────────────

test('generated POST payload includes required fields', function () {
    $admin = p10dAdminUser();
    $app = p10dApp();

    AppModule::factory()->create(['studio_app_id' => $app->id, 'module_key' => 'dynamic_api', 'is_enabled' => true]);

    $entity = DynamicEntity::factory()->create([
        'studio_app_id' => $app->id,
        'api_path' => 'products',
        'allow_create' => true,
    ]);

    DynamicField::factory()->create([
        'dynamic_entity_id' => $entity->id,
        'key' => 'title',
        'label' => 'Title',
        'type' => DynamicFieldType::String,
        'is_required' => true,
    ]);

    DynamicField::factory()->create([
        'dynamic_entity_id' => $entity->id,
        'key' => 'notes',
        'label' => 'Notes',
        'type' => DynamicFieldType::Text,
        'is_required' => false,
    ]);

    $this->actingAs($admin);

    $page = Livewire::test(AppWorkspace::class, ['record' => $app->id]);
    $entity->load('dynamicFields');
    $payload = $page->instance()->buildEntityPayload($entity);

    expect($payload)->toHaveKey('title');
    expect($payload)->not->toHaveKey('notes');
});

test('enum field uses first allowed option in example payload', function () {
    $admin = p10dAdminUser();
    $app = p10dApp();

    AppModule::factory()->create(['studio_app_id' => $app->id, 'module_key' => 'dynamic_api', 'is_enabled' => true]);

    $entity = DynamicEntity::factory()->create([
        'studio_app_id' => $app->id,
        'api_path' => 'tickets',
        'allow_create' => true,
    ]);

    DynamicField::factory()->create([
        'dynamic_entity_id' => $entity->id,
        'key' => 'status',
        'label' => 'Status',
        'type' => DynamicFieldType::Enum,
        'options' => ['open', 'in_progress', 'closed'],
        'is_required' => true,
    ]);

    $this->actingAs($admin);

    $page = Livewire::test(AppWorkspace::class, ['record' => $app->id]);
    $entity->load('dynamicFields');
    $payload = $page->instance()->buildEntityPayload($entity);

    expect($payload['status'])->toBe('open');
});

test('known visitor management entity uses smart payload', function () {
    $admin = p10dAdminUser();
    $app = p10dApp();

    AppModule::factory()->create(['studio_app_id' => $app->id, 'module_key' => 'dynamic_api', 'is_enabled' => true]);

    $entity = DynamicEntity::factory()->create([
        'studio_app_id' => $app->id,
        'api_path' => 'visitors',
        'allow_create' => true,
    ]);

    $this->actingAs($admin);

    $page = Livewire::test(AppWorkspace::class, ['record' => $app->id]);
    $entity->load('dynamicFields');
    $payload = $page->instance()->buildEntityPayload($entity);

    expect($payload)->toHaveKey('full_name');
    expect($payload)->toHaveKey('email');
    expect($payload['full_name'])->toBe('Priya Shah');
});

// ─── Generated API docs ───────────────────────────────────────────────────────

test('generated docs section is visible in workspace', function () {
    $admin = p10dAdminUser();
    $app = p10dApp();

    $this->actingAs($admin);

    Livewire::test(AppWorkspace::class, ['record' => $app->id])
        ->assertSee('API Documentation');
});

test('generated docs includes base URL section', function () {
    $admin = p10dAdminUser();
    $app = p10dApp(['api_namespace' => 'docs-api']);

    $this->actingAs($admin);

    $page = Livewire::test(AppWorkspace::class, ['record' => $app->id]);
    $sections = $page->instance()->getApiDocSections();
    $baseSection = collect($sections)->firstWhere('section', 'base_url');

    expect($baseSection)->not->toBeNull();
    expect($baseSection['content'])->toContain('/api/docs-api');
});

test('generated docs includes response format section', function () {
    $admin = p10dAdminUser();
    $app = p10dApp();

    $this->actingAs($admin);

    $page = Livewire::test(AppWorkspace::class, ['record' => $app->id]);
    $sections = $page->instance()->getApiDocSections();
    $section = collect($sections)->firstWhere('section', 'response_format');

    expect($section)->not->toBeNull();
    expect($section['content'])->toContain('data');
});

test('generated docs includes error codes section', function () {
    $admin = p10dAdminUser();
    $app = p10dApp();

    $this->actingAs($admin);

    $page = Livewire::test(AppWorkspace::class, ['record' => $app->id]);
    $sections = $page->instance()->getApiDocSections();
    $section = collect($sections)->firstWhere('section', 'error_codes');

    expect($section)->not->toBeNull();
    expect($section['content'])->toContain('401');
    expect($section['content'])->toContain('422');
});

test('generated docs includes rate limits section', function () {
    $admin = p10dAdminUser();
    $app = p10dApp();

    $this->actingAs($admin);

    $page = Livewire::test(AppWorkspace::class, ['record' => $app->id]);
    $sections = $page->instance()->getApiDocSections();
    $section = collect($sections)->firstWhere('section', 'rate_limits');

    expect($section)->not->toBeNull();
    expect($section['content'])->toContain('429');
});

test('generated docs includes enabled features section', function () {
    $admin = p10dAdminUser();
    $app = p10dApp();

    AppModule::factory()->create(['studio_app_id' => $app->id, 'module_key' => 'auth', 'is_enabled' => true]);

    $this->actingAs($admin);

    $page = Livewire::test(AppWorkspace::class, ['record' => $app->id]);
    $sections = $page->instance()->getApiDocSections();
    $section = collect($sections)->firstWhere('section', 'enabled_features');

    expect($section)->not->toBeNull();
    expect($section['content'])->toContain('Auth');
});

test('generated docs includes dynamic entity field table', function () {
    $admin = p10dAdminUser();
    $app = p10dApp();

    AppModule::factory()->create(['studio_app_id' => $app->id, 'module_key' => 'dynamic_api', 'is_enabled' => true]);

    $entity = DynamicEntity::factory()->create([
        'studio_app_id' => $app->id,
        'name' => 'Orders',
        'api_path' => 'orders',
    ]);

    DynamicField::factory()->create([
        'dynamic_entity_id' => $entity->id,
        'key' => 'order_number',
        'label' => 'Order Number',
        'type' => DynamicFieldType::String,
        'is_required' => true,
    ]);

    $this->actingAs($admin);

    $page = Livewire::test(AppWorkspace::class, ['record' => $app->id]);
    $sections = $page->instance()->getApiDocSections();
    $entitySection = collect($sections)->firstWhere('section', 'entity_orders');

    expect($entitySection)->not->toBeNull();
    expect($entitySection['content'])->toContain('order_number');
    expect($entitySection['content'])->toContain('Order Number');
});

// ─── Markdown docs export ─────────────────────────────────────────────────────

test('generateMarkdownDocs returns string containing app name', function () {
    $admin = p10dAdminUser();
    $app = p10dApp(['name' => 'Commerce Platform']);

    $this->actingAs($admin);

    $page = Livewire::test(AppWorkspace::class, ['record' => $app->id]);
    $markdown = $page->instance()->generateMarkdownDocs();

    expect($markdown)->toBeString();
    expect($markdown)->toContain('Commerce Platform');
});

test('generateMarkdownDocs includes all section titles', function () {
    $admin = p10dAdminUser();
    $app = p10dApp();

    $this->actingAs($admin);

    $page = Livewire::test(AppWorkspace::class, ['record' => $app->id]);
    $markdown = $page->instance()->generateMarkdownDocs();

    expect($markdown)->toContain('## Getting Started');
    expect($markdown)->toContain('## Base URL');
    expect($markdown)->toContain('## Error Codes');
    expect($markdown)->toContain('## Rate Limits');
});

// ─── Quick actions ────────────────────────────────────────────────────────────

test('missing API key shows Create API Key quick action', function () {
    $admin = p10dAdminUser();
    $app = p10dApp();

    $this->actingAs($admin);

    $page = Livewire::test(AppWorkspace::class, ['record' => $app->id]);
    $actions = $page->instance()->getQuickActions();
    $labels = collect($actions)->pluck('label');

    expect($labels)->toContain('Create API Key');
});

test('missing App Access shows Add App Access quick action', function () {
    $admin = p10dAdminUser();
    $app = p10dApp();

    $this->actingAs($admin);

    $page = Livewire::test(AppWorkspace::class, ['record' => $app->id]);
    $actions = $page->instance()->getQuickActions();
    $labels = collect($actions)->pluck('label');

    expect($labels)->toContain('Add App Access');
});

test('dynamic_api enabled with no Data Model shows Create Data Model quick action', function () {
    $admin = p10dAdminUser();
    $app = p10dApp();

    AppModule::factory()->create(['studio_app_id' => $app->id, 'module_key' => 'dynamic_api', 'is_enabled' => true]);

    $this->actingAs($admin);

    $page = Livewire::test(AppWorkspace::class, ['record' => $app->id]);
    $actions = $page->instance()->getQuickActions();
    $labels = collect($actions)->pluck('label');

    expect($labels)->toContain('Create Data Model');
});

test('media enabled with no collection shows Create Media Collection quick action', function () {
    $admin = p10dAdminUser();
    $app = p10dApp();

    AppModule::factory()->create(['studio_app_id' => $app->id, 'module_key' => 'media', 'is_enabled' => true]);

    $this->actingAs($admin);

    $page = Livewire::test(AppWorkspace::class, ['record' => $app->id]);
    $actions = $page->instance()->getQuickActions();
    $labels = collect($actions)->pluck('label');

    expect($labels)->toContain('Create Media Collection');
});

test('devices enabled with no device type shows Create Device Type quick action', function () {
    $admin = p10dAdminUser();
    $app = p10dApp();

    AppModule::factory()->create(['studio_app_id' => $app->id, 'module_key' => 'devices', 'is_enabled' => true]);

    $this->actingAs($admin);

    $page = Livewire::test(AppWorkspace::class, ['record' => $app->id]);
    $actions = $page->instance()->getQuickActions();
    $labels = collect($actions)->pluck('label');

    expect($labels)->toContain('Create Device Type');
});

test('quick actions are empty when app is fully configured', function () {
    $admin = p10dAdminUser();
    $app = p10dApp();

    AppKey::factory()->create(['studio_app_id' => $app->id, 'revoked_at' => null, 'expires_at' => null]);
    AppUserMembership::factory()->create(['studio_app_id' => $app->id, 'status' => 'active']);

    $this->actingAs($admin);

    $page = Livewire::test(AppWorkspace::class, ['record' => $app->id]);
    $actions = $page->instance()->getQuickActions();

    expect($actions)->toBeEmpty();
});

test('quick actions section appears in workspace when actions exist', function () {
    $admin = p10dAdminUser();
    $app = p10dApp();

    $this->actingAs($admin);

    Livewire::test(AppWorkspace::class, ['record' => $app->id])
        ->assertSee('Setup Actions');
});

// ─── Visitor Management guidance ──────────────────────────────────────────────

test('visitor management guide shown for visitor namespace', function () {
    $admin = p10dAdminUser();
    $app = p10dApp(['api_namespace' => 'visitor-mgmt']);

    $this->actingAs($admin);

    $page = Livewire::test(AppWorkspace::class, ['record' => $app->id]);

    expect($page->instance()->showVisitorManagementGuide())->toBeTrue();
});

test('visitor management guide not shown for unrelated namespace', function () {
    $admin = p10dAdminUser();
    $app = p10dApp(['api_namespace' => 'commerce-api']);

    $this->actingAs($admin);

    $page = Livewire::test(AppWorkspace::class, ['record' => $app->id]);

    expect($page->instance()->showVisitorManagementGuide())->toBeFalse();
});

test('visitor management guide contains expected data models', function () {
    $admin = p10dAdminUser();
    $app = p10dApp(['api_namespace' => 'visitor-mgmt']);

    $this->actingAs($admin);

    $page = Livewire::test(AppWorkspace::class, ['record' => $app->id]);
    $guide = $page->instance()->getVisitorManagementGuide();

    $modelNames = collect($guide['data_models'])->pluck('name');

    expect($modelNames)->toContain('visitors');
    expect($modelNames)->toContain('hosts');
    expect($modelNames)->toContain('visits');
    expect($modelNames)->toContain('invitations');
    expect($modelNames)->toContain('consents');
});

test('visitor management guide contains recommended feature flags', function () {
    $admin = p10dAdminUser();
    $app = p10dApp(['api_namespace' => 'visitor-mgmt']);

    $this->actingAs($admin);

    $page = Livewire::test(AppWorkspace::class, ['record' => $app->id]);
    $guide = $page->instance()->getVisitorManagementGuide();

    expect($guide['feature_flags'])->toContain('qr_pre_registration');
    expect($guide['feature_flags'])->toContain('host_notifications');
    expect($guide['feature_flags'])->toContain('consent_capture');
});

test('visitor management section appears in blade when namespace matches', function () {
    $admin = p10dAdminUser();
    $app = p10dApp(['api_namespace' => 'visitor-api', 'name' => 'Visitor Check-in']);

    $this->actingAs($admin);

    Livewire::test(AppWorkspace::class, ['record' => $app->id])
        ->assertSee('Build a Visitor Management API');
});
