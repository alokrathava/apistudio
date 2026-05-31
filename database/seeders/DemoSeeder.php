<?php

namespace Database\Seeders;

use App\Enums\AppUserMembershipStatus;
use App\Enums\AppUserRole;
use App\Enums\DeviceCategory;
use App\Enums\DynamicFieldType;
use App\Enums\StudioAppStatus;
use App\Models\AppKey;
use App\Models\AppModule;
use App\Models\AppSetting;
use App\Models\AppUserMembership;
use App\Models\DeviceType;
use App\Models\DynamicEntity;
use App\Models\DynamicField;
use App\Models\FeatureFlag;
use App\Models\MediaCollection;
use App\Models\StudioApp;
use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * Local/demo seeder — safe for development only.
 * Run with: php artisan db:seed --class=DemoSeeder
 */
class DemoSeeder extends Seeder
{
    public function run(): void
    {
        $this->command->info('Seeding demo data for API Studio...');

        $admin = $this->seedAdmin();
        $demoUser = $this->seedDemoUser();

        $mobileApp = $this->seedMobileApp($admin, $demoUser);
        $this->seedMobileAppData($mobileApp);

        $iotApp = $this->seedIotApp($admin);
        $this->seedIotAppData($iotApp);

        $this->command->info('Demo seed complete. Use these credentials:');
        $this->command->table(
            ['Role', 'Email', 'Password'],
            [
                ['Admin (Filament)', 'admin@apistudio.local', 'password'],
                ['API User (demo-mobile)', 'demo@apistudio.local', 'password'],
            ]
        );
    }

    private function seedAdmin(): User
    {
        return User::firstOrCreate(
            ['email' => 'admin@apistudio.local'],
            [
                'name' => 'API Studio Admin',
                'password' => 'password',
            ]
        );
    }

    private function seedDemoUser(): User
    {
        return User::firstOrCreate(
            ['email' => 'demo@apistudio.local'],
            [
                'name' => 'Demo User',
                'password' => 'password',
            ]
        );
    }

    private function seedMobileApp(User $admin, User $demoUser): StudioApp
    {
        /** @var StudioApp $app */
        $app = StudioApp::firstOrCreate(
            ['api_namespace' => 'demo-mobile'],
            [
                'name' => 'Demo Mobile App',
                'slug' => 'demo-mobile',
                'description' => 'A demo mobile app for local development and testing.',
                'status' => StudioAppStatus::Active,
                'is_enabled' => true,
            ]
        );

        foreach (['auth', 'media', 'devices', 'dynamic'] as $moduleKey) {
            AppModule::firstOrCreate(
                ['studio_app_id' => $app->id, 'key' => $moduleKey],
                [
                    'name' => ucfirst($moduleKey),
                    'is_enabled' => true,
                    'description' => "The {$moduleKey} module.",
                    'metadata' => null,
                ]
            );
        }

        AppUserMembership::firstOrCreate(
            ['studio_app_id' => $app->id, 'user_id' => $admin->id],
            [
                'role' => AppUserRole::Owner,
                'status' => AppUserMembershipStatus::Active,
                'joined_at' => now(),
            ]
        );

        AppUserMembership::firstOrCreate(
            ['studio_app_id' => $app->id, 'user_id' => $demoUser->id],
            [
                'role' => AppUserRole::Viewer,
                'status' => AppUserMembershipStatus::Active,
                'joined_at' => now(),
            ]
        );

        $keyExists = $app->appKeys()->where('name', 'Demo Server Key')->exists();
        if (! $keyExists) {
            $keyData = AppKey::generateKey();
            $app->appKeys()->create([
                'name' => 'Demo Server Key',
                'key_prefix' => $keyData['prefix'],
                'key_hash' => $keyData['hash'],
                'abilities' => ['read', 'write'],
                'expires_at' => null,
                'revoked_at' => null,
            ]);
            $this->command->warn("Demo Mobile App raw key (local-only, save it): {$keyData['rawKey']}");
        }

        return $app;
    }

    private function seedMobileAppData(StudioApp $app): void
    {
        AppSetting::firstOrCreate(
            ['studio_app_id' => $app->id, 'key' => 'minimum_app_version'],
            [
                'label' => 'Minimum App Version',
                'type' => 'string',
                'value' => '1.0.0',
                'is_public' => true,
                'is_encrypted' => false,
                'group' => 'versioning',
                'sort_order' => 1,
            ]
        );

        AppSetting::firstOrCreate(
            ['studio_app_id' => $app->id, 'key' => 'latest_app_version'],
            [
                'label' => 'Latest App Version',
                'type' => 'string',
                'value' => '1.2.0',
                'is_public' => true,
                'is_encrypted' => false,
                'group' => 'versioning',
                'sort_order' => 2,
            ]
        );

        AppSetting::firstOrCreate(
            ['studio_app_id' => $app->id, 'key' => 'force_update'],
            [
                'label' => 'Force Update',
                'type' => 'boolean',
                'value' => 'false',
                'is_public' => true,
                'is_encrypted' => false,
                'group' => 'versioning',
                'sort_order' => 3,
            ]
        );

        AppSetting::firstOrCreate(
            ['studio_app_id' => $app->id, 'key' => 'support_email'],
            [
                'label' => 'Support Email',
                'type' => 'email',
                'value' => 'support@example.com',
                'is_public' => true,
                'is_encrypted' => false,
                'group' => 'contact',
                'sort_order' => 10,
            ]
        );

        AppSetting::firstOrCreate(
            ['studio_app_id' => $app->id, 'key' => 'internal_api_secret'],
            [
                'label' => 'Internal API Secret',
                'type' => 'string',
                'value' => 'demo-secret-local-only',
                'is_public' => false,
                'is_encrypted' => true,
                'group' => 'security',
                'sort_order' => 100,
            ]
        );

        FeatureFlag::firstOrCreate(
            ['studio_app_id' => $app->id, 'key' => 'dark_mode'],
            [
                'name' => 'Dark Mode',
                'is_enabled' => true,
                'is_public' => true,
                'rollout_percentage' => 100,
            ]
        );

        FeatureFlag::firstOrCreate(
            ['studio_app_id' => $app->id, 'key' => 'beta_features'],
            [
                'name' => 'Beta Features',
                'is_enabled' => true,
                'is_public' => true,
                'rollout_percentage' => 25,
            ]
        );

        MediaCollection::firstOrCreate(
            ['studio_app_id' => $app->id, 'slug' => 'avatars'],
            [
                'name' => 'Avatars',
                'description' => 'User avatar images.',
                'is_enabled' => true,
            ]
        );

        MediaCollection::firstOrCreate(
            ['studio_app_id' => $app->id, 'slug' => 'content'],
            [
                'name' => 'Content',
                'description' => 'General content images and files.',
                'is_enabled' => true,
            ]
        );

        /** @var DynamicEntity $articles */
        $articles = DynamicEntity::firstOrCreate(
            ['studio_app_id' => $app->id, 'api_path' => 'articles'],
            [
                'name' => 'Articles',
                'slug' => 'articles',
                'description' => 'Demo article content.',
                'is_enabled' => true,
                'is_public' => true,
                'allow_create' => true,
                'allow_read' => true,
                'allow_update' => true,
                'allow_delete' => true,
            ]
        );

        foreach ($this->articleFields() as $fieldData) {
            DynamicField::firstOrCreate(
                ['dynamic_entity_id' => $articles->id, 'key' => $fieldData['key']],
                array_merge($fieldData, ['dynamic_entity_id' => $articles->id])
            );
        }

        /** @var DynamicEntity $profiles */
        $profiles = DynamicEntity::firstOrCreate(
            ['studio_app_id' => $app->id, 'api_path' => 'profiles'],
            [
                'name' => 'Profiles',
                'slug' => 'profiles',
                'description' => 'User profiles (auth-gated).',
                'is_enabled' => true,
                'is_public' => false,
                'allow_create' => true,
                'allow_read' => true,
                'allow_update' => true,
                'allow_delete' => false,
            ]
        );

        foreach ($this->profileFields() as $fieldData) {
            DynamicField::firstOrCreate(
                ['dynamic_entity_id' => $profiles->id, 'key' => $fieldData['key']],
                array_merge($fieldData, ['dynamic_entity_id' => $profiles->id])
            );
        }
    }

    private function seedIotApp(User $admin): StudioApp
    {
        /** @var StudioApp $app */
        $app = StudioApp::firstOrCreate(
            ['api_namespace' => 'demo-iot'],
            [
                'name' => 'Demo IoT App',
                'slug' => 'demo-iot',
                'description' => 'A demo IoT/device-focused app for local development.',
                'status' => StudioAppStatus::Active,
                'is_enabled' => true,
            ]
        );

        AppUserMembership::firstOrCreate(
            ['studio_app_id' => $app->id, 'user_id' => $admin->id],
            [
                'role' => AppUserRole::Owner,
                'status' => AppUserMembershipStatus::Active,
                'joined_at' => now(),
            ]
        );

        return $app;
    }

    private function seedIotAppData(StudioApp $app): void
    {
        DeviceType::firstOrCreate(
            ['studio_app_id' => $app->id, 'key' => 'sensor'],
            [
                'name' => 'Sensor Node',
                'description' => 'A generic IoT sensor node.',
                'category' => DeviceCategory::Sensor,
                'is_enabled' => true,
                'metadata' => null,
            ]
        );

        DeviceType::firstOrCreate(
            ['studio_app_id' => $app->id, 'key' => 'gateway'],
            [
                'name' => 'Gateway',
                'description' => 'A network gateway device.',
                'category' => DeviceCategory::Gateway,
                'is_enabled' => true,
                'metadata' => null,
            ]
        );

        AppSetting::firstOrCreate(
            ['studio_app_id' => $app->id, 'key' => 'check_in_interval_seconds'],
            [
                'label' => 'Check-In Interval (seconds)',
                'type' => 'integer',
                'value' => '60',
                'is_public' => true,
                'is_encrypted' => false,
                'group' => 'devices',
                'sort_order' => 1,
            ]
        );
    }

    /** @return array<int, array<string, mixed>> */
    private function articleFields(): array
    {
        return [
            ['key' => 'title', 'label' => 'Title', 'type' => DynamicFieldType::String, 'is_required' => true, 'is_unique' => false, 'is_searchable' => true, 'is_filterable' => false, 'sort_order' => 1, 'options' => null, 'default_value' => null, 'validation_rules' => null],
            ['key' => 'body', 'label' => 'Body', 'type' => DynamicFieldType::Text, 'is_required' => false, 'is_unique' => false, 'is_searchable' => false, 'is_filterable' => false, 'sort_order' => 2, 'options' => null, 'default_value' => null, 'validation_rules' => null],
            ['key' => 'published', 'label' => 'Published', 'type' => DynamicFieldType::Boolean, 'is_required' => false, 'is_unique' => false, 'is_searchable' => false, 'is_filterable' => true, 'sort_order' => 3, 'options' => null, 'default_value' => null, 'validation_rules' => null],
            ['key' => 'published_at', 'label' => 'Published At', 'type' => DynamicFieldType::DateTime, 'is_required' => false, 'is_unique' => false, 'is_searchable' => false, 'is_filterable' => false, 'sort_order' => 4, 'options' => null, 'default_value' => null, 'validation_rules' => null],
        ];
    }

    /** @return array<int, array<string, mixed>> */
    private function profileFields(): array
    {
        return [
            ['key' => 'username', 'label' => 'Username', 'type' => DynamicFieldType::String, 'is_required' => true, 'is_unique' => true, 'is_searchable' => true, 'is_filterable' => false, 'sort_order' => 1, 'options' => null, 'default_value' => null, 'validation_rules' => null],
            ['key' => 'bio', 'label' => 'Bio', 'type' => DynamicFieldType::Text, 'is_required' => false, 'is_unique' => false, 'is_searchable' => false, 'is_filterable' => false, 'sort_order' => 2, 'options' => null, 'default_value' => null, 'validation_rules' => null],
            ['key' => 'avatar_id', 'label' => 'Avatar', 'type' => DynamicFieldType::MediaId, 'is_required' => false, 'is_unique' => false, 'is_searchable' => false, 'is_filterable' => false, 'sort_order' => 3, 'options' => null, 'default_value' => null, 'validation_rules' => null],
        ];
    }
}
