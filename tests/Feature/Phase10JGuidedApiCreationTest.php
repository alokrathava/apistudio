<?php

use App\Enums\AppUserMembershipStatus;
use App\Enums\AppUserRole;
use App\Enums\DynamicFieldType;
use App\Enums\StudioAppStatus;
use App\Filament\Pages\CreateApiWizard;
use App\Filament\Resources\StudioApps\Pages\AppWorkspace;
use App\Filament\Resources\StudioApps\Pages\DataModelBuilder;
use App\Filament\Resources\StudioApps\StudioAppResource;
use App\Models\AppKey;
use App\Models\AppModule;
use App\Models\AppSetting;
use App\Models\AppUserMembership;
use App\Models\DynamicEntity;
use App\Models\DynamicField;
use App\Models\FeatureFlag;
use App\Models\StudioApp;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;

uses(RefreshDatabase::class);

function p10jAdmin(): User
{
    Role::firstOrCreate(['name' => 'super_admin', 'guard_name' => 'web']);
    $user = User::factory()->create();
    $user->assignRole('super_admin');

    return $user;
}

function p10jApp(array $overrides = []): StudioApp
{
    return StudioApp::factory()->create(array_merge([
        'status' => StudioAppStatus::Active,
        'is_enabled' => true,
        'api_namespace' => 'test-api-'.uniqid(),
    ], $overrides));
}

// ─── Wizard Access ────────────────────────────────────────────────────────────

describe('Phase 10J — Wizard Access', function () {
    it('authorised admin can access Create API Wizard', function () {
        $admin = p10jAdmin();
        $this->actingAs($admin);

        Livewire::test(CreateApiWizard::class)
            ->assertOk()
            ->assertSee('API App Identity');
    });

    it('non-admin cannot access Create API Wizard', function () {
        $user = User::factory()->create();

        $response = $this->actingAs($user)
            ->get('/admin/create-api');

        $response->assertForbidden();
    });

    it('wizard navigation label is Create API App', function () {
        expect(CreateApiWizard::getNavigationLabel())->toBe('Create API App');
    });

    it('wizard navigation group is API Apps', function () {
        expect(CreateApiWizard::getNavigationGroup())->toBe('API Apps');
    });
});

// ─── Wizard — App Creation ────────────────────────────────────────────────────

describe('Phase 10J — Wizard App Creation', function () {
    it('creates a StudioApp with selected features', function () {
        $admin = p10jAdmin();
        $this->actingAs($admin);

        $slug = 'test-wizard-app-'.uniqid();

        Livewire::test(CreateApiWizard::class)
            ->fillForm([
                'name' => 'Test Wizard App',
                'slug' => $slug,
                'api_namespace' => $slug,
                'template' => 'blank',
                'features' => ['auth', 'settings', 'dynamic_api'],
                'create_api_key' => false,
                'create_app_access' => false,
                'starter_settings_keys' => [],
                'starter_flags_keys' => [],
                'create_data_model' => false,
            ])
            ->call('create');

        $app = StudioApp::where('slug', $slug)->first();
        expect($app)->not->toBeNull();
        expect($app->name)->toBe('Test Wizard App');
        expect($app->status)->toBe(StudioAppStatus::Active);
        expect($app->is_enabled)->toBeTrue();

        $modules = AppModule::where('studio_app_id', $app->id)->pluck('module_key')->toArray();
        expect($modules)->toContain('auth');
        expect($modules)->toContain('settings');
        expect($modules)->toContain('dynamic_api');
    });

    it('creates API key safely — raw key not stored in database', function () {
        $admin = p10jAdmin();
        $this->actingAs($admin);

        $slug = 'test-key-app-'.uniqid();

        Livewire::test(CreateApiWizard::class)
            ->fillForm([
                'name' => 'Key Test App',
                'slug' => $slug,
                'api_namespace' => $slug,
                'template' => 'blank',
                'features' => ['auth'],
                'create_api_key' => true,
                'api_key_name' => 'Production Server',
                'api_key_abilities' => ['read', 'write'],
                'create_app_access' => false,
                'starter_settings_keys' => [],
                'starter_flags_keys' => [],
                'create_data_model' => false,
            ])
            ->call('create');

        $app = StudioApp::where('slug', $slug)->first();
        $key = AppKey::where('studio_app_id', $app->id)->first();

        expect($key)->not->toBeNull();
        expect($key->name)->toBe('Production Server');
        expect($key->abilities)->toBe(['read', 'write']);
        expect($key->key_prefix)->toStartWith('ask_');
        expect($key->key_hash)->not->toBeEmpty();
        expect(strlen($key->key_hash))->toBe(64); // sha256 = 64 hex chars
    });

    it('creates AppUserMembership when app access is requested', function () {
        $admin = p10jAdmin();
        $member = User::factory()->create();
        $this->actingAs($admin);

        $slug = 'test-access-app-'.uniqid();

        Livewire::test(CreateApiWizard::class)
            ->fillForm([
                'name' => 'Access Test App',
                'slug' => $slug,
                'api_namespace' => $slug,
                'template' => 'blank',
                'features' => ['auth'],
                'create_api_key' => false,
                'create_app_access' => true,
                'app_access_user_id' => $member->id,
                'app_access_role' => AppUserRole::Developer->value,
                'starter_settings_keys' => [],
                'starter_flags_keys' => [],
                'create_data_model' => false,
            ])
            ->call('create');

        $app = StudioApp::where('slug', $slug)->first();
        $membership = AppUserMembership::where('studio_app_id', $app->id)
            ->where('user_id', $member->id)
            ->first();

        expect($membership)->not->toBeNull();
        expect($membership->role)->toBe(AppUserRole::Developer);
        expect($membership->status)->toBe(AppUserMembershipStatus::Active);
    });

    it('creates starter settings from selected keys', function () {
        $admin = p10jAdmin();
        $this->actingAs($admin);

        $slug = 'test-settings-app-'.uniqid();

        Livewire::test(CreateApiWizard::class)
            ->fillForm([
                'name' => 'Settings Test App',
                'slug' => $slug,
                'api_namespace' => $slug,
                'template' => 'blank',
                'features' => ['settings'],
                'create_api_key' => false,
                'create_app_access' => false,
                'starter_settings_keys' => ['support_email', 'privacy_policy_url'],
                'starter_flags_keys' => [],
                'create_data_model' => false,
            ])
            ->call('create');

        $app = StudioApp::where('slug', $slug)->first();
        $settingKeys = AppSetting::where('studio_app_id', $app->id)->pluck('key')->toArray();

        expect($settingKeys)->toContain('support_email');
        expect($settingKeys)->toContain('privacy_policy_url');
    });

    it('creates starter feature flags from selected keys', function () {
        $admin = p10jAdmin();
        $this->actingAs($admin);

        $slug = 'test-flags-app-'.uniqid();

        Livewire::test(CreateApiWizard::class)
            ->fillForm([
                'name' => 'Flags Test App',
                'slug' => $slug,
                'api_namespace' => $slug,
                'template' => 'blank',
                'features' => ['feature_flags'],
                'create_api_key' => false,
                'create_app_access' => false,
                'starter_settings_keys' => [],
                'starter_flags_keys' => ['beta_enabled', 'new_dashboard'],
                'create_data_model' => false,
            ])
            ->call('create');

        $app = StudioApp::where('slug', $slug)->first();
        $flagKeys = FeatureFlag::where('studio_app_id', $app->id)->pluck('key')->toArray();

        expect($flagKeys)->toContain('beta_enabled');
        expect($flagKeys)->toContain('new_dashboard');
    });

    it('creates DynamicEntity and DynamicFields when data model is configured', function () {
        $admin = p10jAdmin();
        $this->actingAs($admin);

        $slug = 'test-entity-app-'.uniqid();

        Livewire::test(CreateApiWizard::class)
            ->fillForm([
                'name' => 'Entity Test App',
                'slug' => $slug,
                'api_namespace' => $slug,
                'template' => 'blank',
                'features' => ['dynamic_api'],
                'create_api_key' => false,
                'create_app_access' => false,
                'starter_settings_keys' => [],
                'starter_flags_keys' => [],
                'create_data_model' => true,
                'entity_name' => 'Visitors',
                'entity_api_path' => 'visitors',
                'entity_is_public' => false,
                'entity_allow_create' => true,
                'entity_allow_read' => true,
                'entity_allow_update' => true,
                'entity_allow_delete' => true,
                'fields' => [
                    [
                        'key' => 'full_name',
                        'label' => 'Full Name',
                        'type' => DynamicFieldType::String->value,
                        'is_required' => true,
                        'is_unique' => false,
                        'is_searchable' => true,
                        'is_filterable' => false,
                        'enum_options' => [],
                    ],
                    [
                        'key' => 'email',
                        'label' => 'Email',
                        'type' => DynamicFieldType::Email->value,
                        'is_required' => false,
                        'is_unique' => true,
                        'is_searchable' => true,
                        'is_filterable' => false,
                        'enum_options' => [],
                    ],
                ],
            ])
            ->call('create');

        $app = StudioApp::where('slug', $slug)->first();
        $entity = DynamicEntity::where('studio_app_id', $app->id)->first();

        expect($entity)->not->toBeNull();
        expect($entity->name)->toBe('Visitors');
        expect($entity->api_path)->toBe('visitors');
        expect($entity->allow_create)->toBeTrue();
        expect($entity->is_public)->toBeFalse();

        $fields = DynamicField::where('dynamic_entity_id', $entity->id)->get();
        expect($fields)->toHaveCount(2);

        $nameField = $fields->firstWhere('key', 'full_name');
        expect($nameField->type)->toBe(DynamicFieldType::String);
        expect($nameField->is_required)->toBeTrue();
        expect($nameField->is_searchable)->toBeTrue();
    });

    it('saves enum options correctly for dropdown fields', function () {
        $admin = p10jAdmin();
        $this->actingAs($admin);

        $slug = 'test-enum-app-'.uniqid();

        Livewire::test(CreateApiWizard::class)
            ->fillForm([
                'name' => 'Enum Test App',
                'slug' => $slug,
                'api_namespace' => $slug,
                'template' => 'blank',
                'features' => ['dynamic_api'],
                'create_api_key' => false,
                'create_app_access' => false,
                'starter_settings_keys' => [],
                'starter_flags_keys' => [],
                'create_data_model' => true,
                'entity_name' => 'Orders',
                'entity_api_path' => 'orders',
                'entity_is_public' => false,
                'entity_allow_create' => true,
                'entity_allow_read' => true,
                'entity_allow_update' => false,
                'entity_allow_delete' => false,
                'fields' => [
                    [
                        'key' => 'status',
                        'label' => 'Status',
                        'type' => DynamicFieldType::Enum->value,
                        'is_required' => true,
                        'is_unique' => false,
                        'is_searchable' => false,
                        'is_filterable' => true,
                        'enum_options' => ['pending', 'completed', 'cancelled'],
                    ],
                ],
            ])
            ->call('create');

        $app = StudioApp::where('slug', $slug)->first();
        $entity = DynamicEntity::where('studio_app_id', $app->id)->first();
        $field = DynamicField::where('dynamic_entity_id', $entity->id)->first();

        expect($field->options)->toBe(['pending', 'completed', 'cancelled']);
    });
});

// ─── Wizard — Validation ──────────────────────────────────────────────────────

describe('Phase 10J — Wizard Validation', function () {
    it('rejects duplicate api_namespace', function () {
        $admin = p10jAdmin();
        p10jApp(['api_namespace' => 'taken-namespace', 'slug' => 'taken-namespace']);
        $this->actingAs($admin);

        Livewire::test(CreateApiWizard::class)
            ->fillForm([
                'name' => 'Duplicate NS App',
                'slug' => 'taken-namespace',
                'api_namespace' => 'taken-namespace',
            ])
            ->call('create')
            ->assertHasFormErrors(['api_namespace']);
    });

    it('rejects duplicate slug', function () {
        $admin = p10jAdmin();
        p10jApp(['slug' => 'taken-slug', 'api_namespace' => 'taken-slug']);
        $this->actingAs($admin);

        Livewire::test(CreateApiWizard::class)
            ->fillForm([
                'name' => 'Duplicate Slug App',
                'slug' => 'taken-slug',
                'api_namespace' => 'another-namespace-'.uniqid(),
            ])
            ->call('create')
            ->assertHasFormErrors(['slug']);
    });
});

// ─── Visitor Management Template ──────────────────────────────────────────────

describe('Phase 10J — Visitor Management Template', function () {
    it('visitor management template creates all selected features and settings', function () {
        $admin = p10jAdmin();
        $this->actingAs($admin);

        $slug = 'vm-test-'.uniqid();

        Livewire::test(CreateApiWizard::class)
            ->fillForm([
                'name' => 'VM App',
                'slug' => $slug,
                'api_namespace' => $slug,
                'template' => 'visitor_management',
                'features' => ['auth', 'settings', 'feature_flags', 'media', 'devices', 'dynamic_api', 'observability'],
                'create_api_key' => false,
                'create_app_access' => false,
                'starter_settings_keys' => ['support_email', 'privacy_policy_url', 'default_retention_days', 'consent_required', 'host_notification_enabled'],
                'starter_flags_keys' => ['qr_pre_registration', 'host_notifications', 'visitor_badges'],
                'create_data_model' => false,
            ])
            ->call('create');

        $app = StudioApp::where('slug', $slug)->first();
        expect($app)->not->toBeNull();

        $modules = AppModule::where('studio_app_id', $app->id)->pluck('module_key')->toArray();
        foreach (['auth', 'settings', 'feature_flags', 'media', 'devices', 'dynamic_api', 'observability'] as $m) {
            expect($modules)->toContain($m);
        }

        $settingKeys = AppSetting::where('studio_app_id', $app->id)->pluck('key')->toArray();
        expect($settingKeys)->toContain('support_email');
        expect($settingKeys)->toContain('consent_required');

        $flagKeys = FeatureFlag::where('studio_app_id', $app->id)->pluck('key')->toArray();
        expect($flagKeys)->toContain('qr_pre_registration');
        expect($flagKeys)->toContain('visitor_badges');
    });

    it('can create visitors data model with enum field through wizard', function () {
        $admin = p10jAdmin();
        $this->actingAs($admin);

        $slug = 'vm-visitors-'.uniqid();

        Livewire::test(CreateApiWizard::class)
            ->fillForm([
                'name' => 'Visitor App',
                'slug' => $slug,
                'api_namespace' => $slug,
                'template' => 'visitor_management',
                'features' => ['dynamic_api'],
                'create_api_key' => false,
                'create_app_access' => false,
                'starter_settings_keys' => [],
                'starter_flags_keys' => [],
                'create_data_model' => true,
                'entity_name' => 'Visitors',
                'entity_api_path' => 'visitors',
                'entity_is_public' => false,
                'entity_allow_create' => true,
                'entity_allow_read' => true,
                'entity_allow_update' => true,
                'entity_allow_delete' => true,
                'fields' => [
                    ['key' => 'full_name', 'label' => 'Full Name', 'type' => 'string', 'is_required' => true, 'is_unique' => false, 'is_searchable' => true, 'is_filterable' => false, 'enum_options' => []],
                    ['key' => 'visitor_type', 'label' => 'Visitor Type', 'type' => 'enum', 'is_required' => true, 'is_unique' => false, 'is_searchable' => false, 'is_filterable' => true, 'enum_options' => ['guest', 'vendor', 'interview', 'courier']],
                ],
            ])
            ->call('create');

        $app = StudioApp::where('slug', $slug)->first();
        $entity = DynamicEntity::where('studio_app_id', $app->id)->where('api_path', 'visitors')->first();

        expect($entity)->not->toBeNull();
        expect($entity->name)->toBe('Visitors');

        $typeField = DynamicField::where('dynamic_entity_id', $entity->id)->where('key', 'visitor_type')->first();
        expect($typeField->type)->toBe(DynamicFieldType::Enum);
        expect($typeField->options)->toContain('guest');
        expect($typeField->options)->toContain('vendor');
    });
});

// ─── Data Model Builder ───────────────────────────────────────────────────────

describe('Phase 10J — Data Model Builder', function () {
    it('authorised admin can access DataModelBuilder', function () {
        $admin = p10jAdmin();
        $app = p10jApp();
        $this->actingAs($admin);

        Livewire::test(DataModelBuilder::class, ['record' => $app->id])
            ->assertOk()
            ->assertSee('Data Model Details');
    });

    it('non-admin cannot access DataModelBuilder', function () {
        $user = User::factory()->create();
        $app = p10jApp();

        $response = $this->actingAs($user)->get(
            route('filament.admin.resources.studio-apps.data-model-builder', $app)
        );

        $response->assertForbidden();
    });

    it('builder creates DynamicEntity and fields for existing app', function () {
        $admin = p10jAdmin();
        $app = p10jApp();
        $this->actingAs($admin);

        Livewire::test(DataModelBuilder::class, ['record' => $app->id])
            ->fillForm([
                'name' => 'Products',
                'api_path' => 'products',
                'is_public' => false,
                'allow_create' => true,
                'allow_read' => true,
                'allow_update' => true,
                'allow_delete' => false,
                'fields' => [
                    ['key' => 'title', 'label' => 'Title', 'type' => 'string', 'is_required' => true, 'is_unique' => false, 'is_searchable' => true, 'is_filterable' => false, 'enum_options' => []],
                    ['key' => 'price', 'label' => 'Price', 'type' => 'float', 'is_required' => true, 'is_unique' => false, 'is_searchable' => false, 'is_filterable' => false, 'enum_options' => []],
                ],
            ])
            ->call('save');

        $entity = DynamicEntity::where('studio_app_id', $app->id)->where('api_path', 'products')->first();
        expect($entity)->not->toBeNull();
        expect($entity->name)->toBe('Products');
        expect($entity->allow_delete)->toBeFalse();

        $fields = DynamicField::where('dynamic_entity_id', $entity->id)->get();
        expect($fields)->toHaveCount(2);

        $priceField = $fields->firstWhere('key', 'price');
        expect($priceField->type)->toBe(DynamicFieldType::Float);
    });

    it('builder endpoint preview uses app api_namespace', function () {
        $admin = p10jAdmin();
        $app = p10jApp(['api_namespace' => 'my-shop']);
        $this->actingAs($admin);

        Livewire::test(DataModelBuilder::class, ['record' => $app->id])
            ->assertSee('/api/my-shop');
    });
});

// ─── App Workspace — Post-Create ──────────────────────────────────────────────

describe('Phase 10J — Workspace Post-Create', function () {
    it('workspace shows Create Data Model action for apps with dynamic_api module', function () {
        $admin = p10jAdmin();
        $app = p10jApp();
        AppModule::factory()->create([
            'studio_app_id' => $app->id,
            'module_key' => 'dynamic_api',
            'is_enabled' => true,
        ]);
        $this->actingAs($admin);

        Livewire::test(AppWorkspace::class, ['record' => $app->id])
            ->assertSee('Create Data Model');
    });
});

// ─── Regression ───────────────────────────────────────────────────────────────

describe('Phase 10J — Regression', function () {
    it('StudioAppResource registers data-model-builder page', function () {
        $pages = StudioAppResource::getPages();
        expect($pages)->toHaveKey('data-model-builder');
    });

    it('CreateApiWizard slug is create-api', function () {
        expect(CreateApiWizard::getSlug())->toBe('create-api');
    });
});
