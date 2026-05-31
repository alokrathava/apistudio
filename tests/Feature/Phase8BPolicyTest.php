<?php

use App\Models\ApiRequestLog;
use App\Models\DeviceCheckIn;
use App\Models\DynamicEntity;
use App\Models\MediaItem;
use App\Models\StudioApp;
use App\Models\User;
use Database\Seeders\AdminPermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed(AdminPermissionSeeder::class);
});

// ── super_admin bypass ────────────────────────────────────────────────────────

test('super_admin bypasses all policy checks via Gate::before', function () {
    $superAdmin = User::factory()->create();
    $superAdmin->assignRole('super_admin');

    $app = StudioApp::factory()->create();

    expect(Gate::forUser($superAdmin)->allows('view', $app))->toBeTrue()
        ->and(Gate::forUser($superAdmin)->allows('create', StudioApp::class))->toBeTrue()
        ->and(Gate::forUser($superAdmin)->allows('delete', $app))->toBeTrue()
        ->and(Gate::forUser($superAdmin)->allows('forceDelete', $app))->toBeTrue();
});

// ── StudioApp policy ──────────────────────────────────────────────────────────

test('admin can viewAny, view, create, update, delete StudioApp', function () {
    $admin = User::factory()->create();
    $admin->assignRole('admin');
    $app = StudioApp::factory()->create();

    expect(Gate::forUser($admin)->allows('viewAny', StudioApp::class))->toBeTrue()
        ->and(Gate::forUser($admin)->allows('view', $app))->toBeTrue()
        ->and(Gate::forUser($admin)->allows('create', StudioApp::class))->toBeTrue()
        ->and(Gate::forUser($admin)->allows('update', $app))->toBeTrue()
        ->and(Gate::forUser($admin)->allows('delete', $app))->toBeTrue();
});

test('admin cannot forceDelete StudioApp', function () {
    $admin = User::factory()->create();
    $admin->assignRole('admin');
    $app = StudioApp::factory()->create();

    expect(Gate::forUser($admin)->allows('forceDelete', $app))->toBeFalse();
});

test('viewer can only viewAny and view StudioApp', function () {
    $viewer = User::factory()->create();
    $viewer->assignRole('viewer');
    $app = StudioApp::factory()->create();

    expect(Gate::forUser($viewer)->allows('viewAny', StudioApp::class))->toBeTrue()
        ->and(Gate::forUser($viewer)->allows('view', $app))->toBeTrue()
        ->and(Gate::forUser($viewer)->allows('create', StudioApp::class))->toBeFalse()
        ->and(Gate::forUser($viewer)->allows('update', $app))->toBeFalse()
        ->and(Gate::forUser($viewer)->allows('delete', $app))->toBeFalse();
});

// ── ApiRequestLog policy — immutable ─────────────────────────────────────────

test('admin, operator, and viewer cannot create, update, or delete ApiRequestLog', function () {
    $log = ApiRequestLog::factory()->create();

    // super_admin bypasses all checks by design — it is excluded here.
    foreach (['admin', 'operator', 'viewer'] as $roleName) {
        $user = User::factory()->create();
        $user->assignRole($roleName);

        expect(Gate::forUser($user)->allows('create', ApiRequestLog::class))->toBeFalse("{$roleName} should not create logs")
            ->and(Gate::forUser($user)->allows('update', $log))->toBeFalse("{$roleName} should not update logs")
            ->and(Gate::forUser($user)->allows('delete', $log))->toBeFalse("{$roleName} should not delete logs");
    }
});

test('admin can viewAny and view ApiRequestLog', function () {
    $admin = User::factory()->create();
    $admin->assignRole('admin');
    $log = ApiRequestLog::factory()->create();

    expect(Gate::forUser($admin)->allows('viewAny', ApiRequestLog::class))->toBeTrue()
        ->and(Gate::forUser($admin)->allows('view', $log))->toBeTrue();
});

// ── DeviceCheckIn policy — immutable ─────────────────────────────────────────

test('admin, operator, and viewer cannot create, update, or delete DeviceCheckIn', function () {
    $checkIn = DeviceCheckIn::factory()->create();

    // super_admin bypasses all checks by design — it is excluded here.
    foreach (['admin', 'operator', 'viewer'] as $roleName) {
        $user = User::factory()->create();
        $user->assignRole($roleName);

        expect(Gate::forUser($user)->allows('create', DeviceCheckIn::class))->toBeFalse("{$roleName} should not create check-ins")
            ->and(Gate::forUser($user)->allows('update', $checkIn))->toBeFalse("{$roleName} should not update check-ins")
            ->and(Gate::forUser($user)->allows('delete', $checkIn))->toBeFalse("{$roleName} should not delete check-ins");
    }
});

// ── User policy — self-delete guard ──────────────────────────────────────────

test('admin cannot delete themselves', function () {
    $admin = User::factory()->create();
    $admin->assignRole('admin');

    expect(Gate::forUser($admin)->allows('delete', $admin))->toBeFalse();
});

test('admin can delete another user', function () {
    $admin = User::factory()->create();
    $admin->assignRole('admin');
    $otherUser = User::factory()->create();

    expect(Gate::forUser($admin)->allows('delete', $otherUser))->toBeTrue();
});

// ── MediaItem policy ──────────────────────────────────────────────────────────

test('operator can create, update, delete MediaItem', function () {
    $operator = User::factory()->create();
    $operator->assignRole('operator');
    $mediaItem = MediaItem::factory()->create();

    expect(Gate::forUser($operator)->allows('create', MediaItem::class))->toBeTrue()
        ->and(Gate::forUser($operator)->allows('update', $mediaItem))->toBeTrue()
        ->and(Gate::forUser($operator)->allows('delete', $mediaItem))->toBeTrue();
});

test('viewer cannot create, update, delete MediaItem', function () {
    $viewer = User::factory()->create();
    $viewer->assignRole('viewer');
    $mediaItem = MediaItem::factory()->create();

    expect(Gate::forUser($viewer)->allows('create', MediaItem::class))->toBeFalse()
        ->and(Gate::forUser($viewer)->allows('update', $mediaItem))->toBeFalse()
        ->and(Gate::forUser($viewer)->allows('delete', $mediaItem))->toBeFalse();
});

// ── DynamicEntity policy ──────────────────────────────────────────────────────

test('operator can manage DynamicEntity', function () {
    $operator = User::factory()->create();
    $operator->assignRole('operator');
    $entity = DynamicEntity::factory()->create();

    expect(Gate::forUser($operator)->allows('create', DynamicEntity::class))->toBeTrue()
        ->and(Gate::forUser($operator)->allows('update', $entity))->toBeTrue()
        ->and(Gate::forUser($operator)->allows('delete', $entity))->toBeTrue();
});

test('operator cannot manage DynamicEntity with forceDelete', function () {
    $operator = User::factory()->create();
    $operator->assignRole('operator');
    $entity = DynamicEntity::factory()->create();

    expect(Gate::forUser($operator)->allows('forceDelete', $entity))->toBeFalse();
});

// ── Unauthenticated / no role ─────────────────────────────────────────────────

test('user with no admin role cannot do anything via policies', function () {
    $user = User::factory()->create();
    $app = StudioApp::factory()->create();

    expect(Gate::forUser($user)->allows('viewAny', StudioApp::class))->toBeFalse()
        ->and(Gate::forUser($user)->allows('view', $app))->toBeFalse()
        ->and(Gate::forUser($user)->allows('create', StudioApp::class))->toBeFalse();
});
