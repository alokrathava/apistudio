<?php

use Database\Seeders\AdminPermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed(AdminPermissionSeeder::class);
});

// ── Roles ─────────────────────────────────────────────────────────────────────

test('seeder creates all four admin roles', function () {
    foreach (['super_admin', 'admin', 'operator', 'viewer'] as $role) {
        expect(Role::where('name', $role)->exists())->toBeTrue("Role '{$role}' missing");
    }
});

// ── Permissions ───────────────────────────────────────────────────────────────

test('seeder creates permissions for every resource and action', function () {
    $resources = [
        'studio_app', 'app_module', 'app_key', 'user', 'app_user_membership',
        'app_setting', 'feature_flag', 'api_request_log', 'media_collection',
        'media_item', 'device_type', 'device', 'device_check_in',
        'dynamic_entity', 'dynamic_field', 'dynamic_record',
    ];
    $actions = ['view_any', 'view', 'create', 'update', 'delete', 'restore', 'force_delete'];

    foreach ($resources as $resource) {
        foreach ($actions as $action) {
            $name = "{$action}:{$resource}";
            expect(Permission::where('name', $name)->exists())->toBeTrue("Permission '{$name}' missing");
        }
    }
});

// ── Idempotency ───────────────────────────────────────────────────────────────

test('seeder is idempotent — running twice creates no duplicates', function () {
    $rolesBefore = Role::count();
    $permsBefore = Permission::count();

    $this->seed(AdminPermissionSeeder::class);

    expect(Role::count())->toBe($rolesBefore)
        ->and(Permission::count())->toBe($permsBefore);
});

// ── Role → Permission assignments ─────────────────────────────────────────────

test('super_admin has all permissions', function () {
    $superAdmin = Role::findByName('super_admin');
    $total = Permission::where('guard_name', 'web')->count();

    expect($superAdmin->permissions->count())->toBe($total);
});

test('admin has view_any and view on all resources', function () {
    $admin = Role::findByName('admin');
    $resources = [
        'studio_app', 'app_module', 'app_key', 'user', 'app_user_membership',
        'app_setting', 'feature_flag', 'api_request_log', 'media_collection',
        'media_item', 'device_type', 'device', 'device_check_in',
        'dynamic_entity', 'dynamic_field', 'dynamic_record',
    ];

    foreach ($resources as $resource) {
        expect($admin->hasPermissionTo("view_any:{$resource}"))->toBeTrue()
            ->and($admin->hasPermissionTo("view:{$resource}"))->toBeTrue();
    }
});

test('admin cannot force_delete any resource', function () {
    $admin = Role::findByName('admin');

    foreach (['studio_app', 'user', 'media_item', 'dynamic_record'] as $resource) {
        expect($admin->hasPermissionTo("force_delete:{$resource}"))->toBeFalse();
    }
});

test('admin cannot write to read-only resources', function () {
    $admin = Role::findByName('admin');

    foreach (['api_request_log', 'device_check_in'] as $resource) {
        expect($admin->hasPermissionTo("create:{$resource}"))->toBeFalse()
            ->and($admin->hasPermissionTo("update:{$resource}"))->toBeFalse()
            ->and($admin->hasPermissionTo("delete:{$resource}"))->toBeFalse();
    }
});

test('operator has write access on operational resources', function () {
    $operator = Role::findByName('operator');

    foreach (['media_collection', 'media_item', 'device', 'device_type', 'dynamic_entity', 'dynamic_field', 'dynamic_record'] as $resource) {
        expect($operator->hasPermissionTo("create:{$resource}"))->toBeTrue()
            ->and($operator->hasPermissionTo("update:{$resource}"))->toBeTrue()
            ->and($operator->hasPermissionTo("delete:{$resource}"))->toBeTrue();
    }
});

test('operator cannot write to platform config resources', function () {
    $operator = Role::findByName('operator');

    foreach (['studio_app', 'app_module', 'app_key', 'user', 'app_user_membership', 'app_setting', 'feature_flag'] as $resource) {
        expect($operator->hasPermissionTo("create:{$resource}"))->toBeFalse()
            ->and($operator->hasPermissionTo("update:{$resource}"))->toBeFalse()
            ->and($operator->hasPermissionTo("delete:{$resource}"))->toBeFalse();
    }
});

test('viewer can only view_any and view', function () {
    $viewer = Role::findByName('viewer');
    $resources = [
        'studio_app', 'app_module', 'media_item', 'dynamic_record', 'api_request_log',
    ];

    foreach ($resources as $resource) {
        expect($viewer->hasPermissionTo("view_any:{$resource}"))->toBeTrue()
            ->and($viewer->hasPermissionTo("view:{$resource}"))->toBeTrue()
            ->and($viewer->hasPermissionTo("create:{$resource}"))->toBeFalse()
            ->and($viewer->hasPermissionTo("update:{$resource}"))->toBeFalse()
            ->and($viewer->hasPermissionTo("delete:{$resource}"))->toBeFalse();
    }
});
