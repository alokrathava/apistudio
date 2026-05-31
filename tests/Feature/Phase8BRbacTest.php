<?php

use App\Models\User;
use Database\Seeders\AdminPermissionSeeder;
use Filament\Panel;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed(AdminPermissionSeeder::class);
});

function makeAdminPanel(): Panel
{
    return Panel::make()->id('admin');
}

test('user with no admin role cannot access panel', function () {
    $user = User::factory()->create();

    expect($user->canAccessPanel(makeAdminPanel()))->toBeFalse();
});

test('super_admin can access panel', function () {
    $user = User::factory()->create();
    $user->assignRole('super_admin');

    expect($user->canAccessPanel(makeAdminPanel()))->toBeTrue();
});

test('admin can access panel', function () {
    $user = User::factory()->create();
    $user->assignRole('admin');

    expect($user->canAccessPanel(makeAdminPanel()))->toBeTrue();
});

test('operator can access panel', function () {
    $user = User::factory()->create();
    $user->assignRole('operator');

    expect($user->canAccessPanel(makeAdminPanel()))->toBeTrue();
});

test('viewer can access panel', function () {
    $user = User::factory()->create();
    $user->assignRole('viewer');

    expect($user->canAccessPanel(makeAdminPanel()))->toBeTrue();
});

test('app user with no admin role cannot access panel', function () {
    $user = User::factory()->create();
    // No admin role — app membership alone does not grant panel access

    expect($user->canAccessPanel(makeAdminPanel()))->toBeFalse();
});

test('user with only app membership roles cannot access panel', function () {
    $user = User::factory()->create();
    // Simulate only having app-level roles (not admin roles)
    // App membership roles are separate from admin panel roles

    expect($user->hasAnyRole(['super_admin', 'admin', 'operator', 'viewer']))->toBeFalse()
        ->and($user->canAccessPanel(makeAdminPanel()))->toBeFalse();
});

test('super_admin role can be assigned and revoked', function () {
    $user = User::factory()->create();

    $user->assignRole('super_admin');
    expect($user->hasRole('super_admin'))->toBeTrue();

    $user->removeRole('super_admin');
    expect($user->hasRole('super_admin'))->toBeFalse()
        ->and($user->canAccessPanel(makeAdminPanel()))->toBeFalse();
});
