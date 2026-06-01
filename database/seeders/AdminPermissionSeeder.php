<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class AdminPermissionSeeder extends Seeder
{
    /** @var list<string> */
    private array $resources = [
        'studio_app',
        'app_module',
        'app_key',
        'user',
        'app_user_membership',
        'app_setting',
        'feature_flag',
        'api_request_log',
        'media_collection',
        'media_item',
        'device_type',
        'device',
        'device_check_in',
        'dynamic_entity',
        'dynamic_field',
        'dynamic_record',
        'client_account',
        'client_user_membership',
        'subscription_plan',
        'client_subscription',
        'client_domain',
        'client_smtp_config',
        'app_health_alert',
        'app_health_alert_notification',
    ];

    /** @var list<string> */
    private array $actions = [
        'view_any',
        'view',
        'create',
        'update',
        'delete',
        'restore',
        'force_delete',
    ];

    /**
     * View-only resources — create/update/delete/restore/force_delete not granted.
     * Note: app_health_alert allows update (acknowledge/resolve) but not create.
     */
    /** @var list<string> */
    private array $readOnlyResources = [
        'api_request_log',
        'device_check_in',
        'app_health_alert_notification',
    ];

    /** Resources where create is disallowed but update is permitted. */
    /** @var list<string> */
    private array $noCreateResources = [
        'app_health_alert',
    ];

    public function run(): void
    {
        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        $this->createPermissions();
        $roles = $this->createRoles();
        $this->assignPermissionsToRoles($roles);
    }

    private function createPermissions(): void
    {
        foreach ($this->resources as $resource) {
            foreach ($this->actions as $action) {
                Permission::firstOrCreate([
                    'name' => "{$action}:{$resource}",
                    'guard_name' => 'web',
                ]);
            }
        }
    }

    /** @return array<string, Role> */
    private function createRoles(): array
    {
        $roleNames = ['super_admin', 'admin', 'operator', 'viewer'];
        $roles = [];

        foreach ($roleNames as $name) {
            $roles[$name] = Role::firstOrCreate([
                'name' => $name,
                'guard_name' => 'web',
            ]);
        }

        return $roles;
    }

    /** @param array<string, Role> $roles */
    private function assignPermissionsToRoles(array $roles): void
    {
        // super_admin bypasses all checks via Gate::before — no permissions needed
        // but we assign all anyway for clarity / audit visibility
        $roles['super_admin']->syncPermissions(Permission::where('guard_name', 'web')->get());

        $this->assignAdminPermissions($roles['admin']);
        $this->assignOperatorPermissions($roles['operator']);
        $this->assignViewerPermissions($roles['viewer']);
    }

    private function assignAdminPermissions(Role $role): void
    {
        $permissions = [];

        foreach ($this->resources as $resource) {
            $isReadOnly = in_array($resource, $this->readOnlyResources, true);
            $noCreate = in_array($resource, $this->noCreateResources, true);

            $permissions[] = "view_any:{$resource}";
            $permissions[] = "view:{$resource}";

            if (! $isReadOnly) {
                if (! $noCreate) {
                    $permissions[] = "create:{$resource}";
                }
                $permissions[] = "update:{$resource}";
                $permissions[] = "delete:{$resource}";
                $permissions[] = "restore:{$resource}";
                // force_delete intentionally excluded — super_admin only
            }
        }

        $role->syncPermissions($permissions);
    }

    private function assignOperatorPermissions(Role $role): void
    {
        // Platform config resources are view-only for operators
        $platformConfigResources = [
            'studio_app',
            'app_module',
            'app_key',
            'user',
            'app_user_membership',
            'app_setting',
            'feature_flag',
            'client_account',
            'client_user_membership',
            'subscription_plan',
            'client_subscription',
            'client_domain',
            'client_smtp_config',
        ];

        $permissions = [];

        foreach ($this->resources as $resource) {
            $isReadOnly = in_array($resource, $this->readOnlyResources, true);
            $noCreate = in_array($resource, $this->noCreateResources, true);
            $isPlatformConfig = in_array($resource, $platformConfigResources, true);

            $permissions[] = "view_any:{$resource}";
            $permissions[] = "view:{$resource}";

            if (! $isReadOnly && ! $isPlatformConfig) {
                if (! $noCreate) {
                    $permissions[] = "create:{$resource}";
                }
                $permissions[] = "update:{$resource}";
                $permissions[] = "delete:{$resource}";
            }

            // app_health_alert allows update (acknowledge/resolve) even for operator
            if ($noCreate && ! $isPlatformConfig) {
                $permissions[] = "update:{$resource}";
            }
        }

        $role->syncPermissions($permissions);
    }

    private function assignViewerPermissions(Role $role): void
    {
        $permissions = [];

        foreach ($this->resources as $resource) {
            $permissions[] = "view_any:{$resource}";
            $permissions[] = "view:{$resource}";
        }

        $role->syncPermissions($permissions);
    }
}
