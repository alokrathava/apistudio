<?php

use App\Enums\AppUserMembershipStatus;
use App\Enums\AppUserRole;
use App\Models\AppUserMembership;
use App\Models\StudioApp;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('membership can be created', function () {
    $membership = AppUserMembership::factory()->create();

    expect($membership)->toBeInstanceOf(AppUserMembership::class)
        ->and($membership->id)->not->toBeNull()
        ->and($membership->status)->toBe(AppUserMembershipStatus::Active);
});

test('membership belongs to user', function () {
    $user = User::factory()->create();
    $membership = AppUserMembership::factory()->for($user)->create();

    expect($membership->user)->toBeInstanceOf(User::class)
        ->and($membership->user->id)->toBe($user->id);
});

test('membership belongs to studio app', function () {
    $app = StudioApp::factory()->create();
    $membership = AppUserMembership::factory()->for($app, 'studioApp')->create();

    expect($membership->studioApp)->toBeInstanceOf(StudioApp::class)
        ->and($membership->studioApp->id)->toBe($app->id);
});

test('duplicate user membership in same app is blocked', function () {
    $app = StudioApp::factory()->create();
    $user = User::factory()->create();

    AppUserMembership::factory()->for($app, 'studioApp')->for($user)->create();

    expect(fn () => AppUserMembership::factory()->for($app, 'studioApp')->for($user)->create())
        ->toThrow(QueryException::class);
});

test('same user can belong to different apps', function () {
    $user = User::factory()->create();
    $app1 = StudioApp::factory()->create();
    $app2 = StudioApp::factory()->create();

    AppUserMembership::factory()->for($app1, 'studioApp')->for($user)->create();
    AppUserMembership::factory()->for($app2, 'studioApp')->for($user)->create();

    expect($user->appUserMemberships)->toHaveCount(2);
});

test('permissions are cast to array', function () {
    $membership = AppUserMembership::factory()->create([
        'permissions' => ['read' => true, 'write' => false],
    ]);

    expect($membership->permissions)->toBeArray()
        ->and($membership->permissions['read'])->toBeTrue()
        ->and($membership->permissions['write'])->toBeFalse();
});

test('isActive returns true for active membership', function () {
    $membership = AppUserMembership::factory()->create(['status' => AppUserMembershipStatus::Active]);

    expect($membership->isActive())->toBeTrue()
        ->and($membership->isSuspended())->toBeFalse()
        ->and($membership->isRemoved())->toBeFalse()
        ->and($membership->isInvited())->toBeFalse();
});

test('isSuspended returns true for suspended membership', function () {
    $membership = AppUserMembership::factory()->suspended()->create();

    expect($membership->isSuspended())->toBeTrue()
        ->and($membership->isActive())->toBeFalse();
});

test('isRemoved returns true for removed membership', function () {
    $membership = AppUserMembership::factory()->removed()->create();

    expect($membership->isRemoved())->toBeTrue()
        ->and($membership->isActive())->toBeFalse();
});

test('user has many app memberships', function () {
    $user = User::factory()->create();
    AppUserMembership::factory()->count(3)->for($user)->create();

    expect($user->appUserMemberships)->toHaveCount(3);
});

test('studio app has many app memberships', function () {
    $app = StudioApp::factory()->create();
    AppUserMembership::factory()->count(2)->for($app, 'studioApp')->create();

    expect($app->appUserMemberships)->toHaveCount(2);
});

test('membership role defaults to viewer', function () {
    $membership = AppUserMembership::factory()->create();

    expect($membership->role)->toBe(AppUserRole::Viewer);
});
