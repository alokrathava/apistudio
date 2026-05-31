<?php

use App\Enums\ClientAccountStatus;
use App\Enums\ClientDomainStatus;
use App\Enums\ClientSmtpStatus;
use App\Enums\ClientSubscriptionStatus;
use App\Enums\ClientUserMembershipStatus;
use App\Enums\ClientUserRole;
use App\Enums\SubscriptionPlanStatus;
use App\Models\AppKey;
use App\Models\ClientAccount;
use App\Models\ClientDomain;
use App\Models\ClientSmtpConfig;
use App\Models\ClientSubscription;
use App\Models\ClientUserMembership;
use App\Models\StudioApp;
use App\Models\SubscriptionPlan;
use App\Models\User;
use Database\Seeders\AdminPermissionSeeder;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Spatie\Permission\Models\Permission;

uses(RefreshDatabase::class);

// ── ClientAccount ─────────────────────────────────────────────────────────────

test('ClientAccount can be created with required fields', function () {
    $account = ClientAccount::factory()->create([
        'name' => 'Acme Corp',
        'slug' => 'acme-corp',
        'status' => ClientAccountStatus::Active,
    ]);

    expect($account->exists)->toBeTrue()
        ->and($account->name)->toBe('Acme Corp')
        ->and($account->slug)->toBe('acme-corp')
        ->and($account->status)->toBe(ClientAccountStatus::Active);
});

test('ClientAccount uuid is auto-generated and unique', function () {
    $a = ClientAccount::factory()->create();
    $b = ClientAccount::factory()->create();

    expect($a->uuid)->not->toBeNull()
        ->and($b->uuid)->not->toBeNull()
        ->and($a->uuid)->not->toBe($b->uuid);
});

test('ClientAccount slug must be unique', function () {
    ClientAccount::factory()->create(['slug' => 'same-slug']);

    expect(fn () => ClientAccount::factory()->create(['slug' => 'same-slug']))
        ->toThrow(QueryException::class);
});

test('ClientAccount metadata is cast to array', function () {
    $account = ClientAccount::factory()->create([
        'metadata' => ['plan_notes' => 'vip', 'source' => 'referral'],
    ]);

    $fresh = $account->fresh();
    expect($fresh->metadata)->toBeArray()
        ->and($fresh->metadata['plan_notes'])->toBe('vip');
});

test('ClientAccount status helpers return correct booleans', function () {
    $active = ClientAccount::factory()->create(['status' => ClientAccountStatus::Active]);
    $trial = ClientAccount::factory()->create(['status' => ClientAccountStatus::Trial]);
    $suspended = ClientAccount::factory()->suspended()->create();
    $archived = ClientAccount::factory()->archived()->create();

    expect($active->isActive())->toBeTrue()
        ->and($active->isTrial())->toBeFalse()
        ->and($trial->isTrial())->toBeTrue()
        ->and($suspended->isSuspended())->toBeTrue()
        ->and($archived->isArchived())->toBeTrue();
});

test('ClientAccount hasMany StudioApps', function () {
    $account = ClientAccount::factory()->create();
    StudioApp::factory()->count(3)->create(['client_account_id' => $account->id]);

    expect($account->studioApps)->toHaveCount(3);
});

test('ClientAccount hasMany ClientUserMemberships', function () {
    $account = ClientAccount::factory()->create();
    ClientUserMembership::factory()->count(2)->create(['client_account_id' => $account->id]);

    expect($account->clientUserMemberships)->toHaveCount(2);
});

test('ClientAccount hasMany ClientSubscriptions', function () {
    $account = ClientAccount::factory()->create();
    ClientSubscription::factory()->count(2)->create(['client_account_id' => $account->id]);

    expect($account->clientSubscriptions)->toHaveCount(2);
});

test('ClientAccount hasMany ClientDomains', function () {
    $account = ClientAccount::factory()->create();
    ClientDomain::factory()->count(2)->create(['client_account_id' => $account->id]);

    expect($account->clientDomains)->toHaveCount(2);
});

test('ClientAccount hasMany ClientSmtpConfigs', function () {
    $account = ClientAccount::factory()->create();
    ClientSmtpConfig::factory()->count(2)->create(['client_account_id' => $account->id]);

    expect($account->clientSmtpConfigs)->toHaveCount(2);
});

test('ClientAccount supports soft deletes', function () {
    $account = ClientAccount::factory()->create();
    $id = $account->id;

    $account->delete();

    expect(ClientAccount::find($id))->toBeNull()
        ->and(ClientAccount::withTrashed()->find($id))->not->toBeNull();
});

// ── StudioApp with ClientAccount ──────────────────────────────────────────────

test('StudioApp can belong to a ClientAccount', function () {
    $account = ClientAccount::factory()->create();
    $app = StudioApp::factory()->create(['client_account_id' => $account->id]);

    expect($app->clientAccount)->not->toBeNull()
        ->and($app->clientAccount->id)->toBe($account->id);
});

test('StudioApp can exist without a ClientAccount', function () {
    $app = StudioApp::factory()->create(['client_account_id' => null]);

    expect($app->client_account_id)->toBeNull()
        ->and($app->clientAccount)->toBeNull();
});

test('StudioApp client_account_id is nulled when ClientAccount is deleted', function () {
    $account = ClientAccount::factory()->create();
    $app = StudioApp::factory()->create(['client_account_id' => $account->id]);

    $account->forceDelete();
    $app->refresh();

    expect($app->client_account_id)->toBeNull();
});

// ── ClientUserMembership ──────────────────────────────────────────────────────

test('ClientUserMembership can be created', function () {
    $account = ClientAccount::factory()->create();
    $user = User::factory()->create();

    $membership = ClientUserMembership::factory()->create([
        'client_account_id' => $account->id,
        'user_id' => $user->id,
        'role' => ClientUserRole::Owner,
        'status' => ClientUserMembershipStatus::Active,
    ]);

    expect($membership->exists)->toBeTrue()
        ->and($membership->role)->toBe(ClientUserRole::Owner);
});

test('ClientUserMembership belongs to ClientAccount', function () {
    $account = ClientAccount::factory()->create();
    $membership = ClientUserMembership::factory()->create(['client_account_id' => $account->id]);

    expect($membership->clientAccount->id)->toBe($account->id);
});

test('ClientUserMembership belongs to User', function () {
    $user = User::factory()->create();
    $membership = ClientUserMembership::factory()->create(['user_id' => $user->id]);

    expect($membership->user->id)->toBe($user->id);
});

test('duplicate user membership for same client is blocked', function () {
    $account = ClientAccount::factory()->create();
    $user = User::factory()->create();

    ClientUserMembership::factory()->create([
        'client_account_id' => $account->id,
        'user_id' => $user->id,
    ]);

    expect(fn () => ClientUserMembership::factory()->create([
        'client_account_id' => $account->id,
        'user_id' => $user->id,
    ]))->toThrow(QueryException::class);
});

test('same user can belong to multiple ClientAccounts', function () {
    $user = User::factory()->create();
    $accountA = ClientAccount::factory()->create();
    $accountB = ClientAccount::factory()->create();

    ClientUserMembership::factory()->create(['client_account_id' => $accountA->id, 'user_id' => $user->id]);
    ClientUserMembership::factory()->create(['client_account_id' => $accountB->id, 'user_id' => $user->id]);

    expect($user->clientUserMemberships)->toHaveCount(2);
});

test('ClientUserMembership permissions cast to array', function () {
    $membership = ClientUserMembership::factory()->create([
        'permissions' => ['can_export' => true, 'can_invite' => false],
    ]);

    $fresh = $membership->fresh();
    expect($fresh->permissions)->toBeArray()
        ->and($fresh->permissions['can_export'])->toBeTrue();
});

test('ClientUserMembership status helpers return correct booleans', function () {
    $active = ClientUserMembership::factory()->create(['status' => ClientUserMembershipStatus::Active]);
    $invited = ClientUserMembership::factory()->invited()->create();
    $suspended = ClientUserMembership::factory()->suspended()->create();
    $removed = ClientUserMembership::factory()->create(['status' => ClientUserMembershipStatus::Removed]);

    expect($active->isActive())->toBeTrue()
        ->and($invited->isInvited())->toBeTrue()
        ->and($suspended->isSuspended())->toBeTrue()
        ->and($removed->isRemoved())->toBeTrue();
});

test('ClientUserMembership does not grant app API access by itself', function () {
    $account = ClientAccount::factory()->create();
    $user = User::factory()->create();
    $app = StudioApp::factory()->create(['client_account_id' => $account->id]);

    ClientUserMembership::factory()->create([
        'client_account_id' => $account->id,
        'user_id' => $user->id,
        'role' => ClientUserRole::Owner,
    ]);

    // No AppUserMembership exists — client membership alone does not imply app access
    expect($user->appUserMemberships()->where('studio_app_id', $app->id)->exists())->toBeFalse();
});

// ── SubscriptionPlan ──────────────────────────────────────────────────────────

test('SubscriptionPlan can be created', function () {
    $plan = SubscriptionPlan::factory()->create([
        'key' => 'starter',
        'name' => 'Starter',
        'price_cents' => 2900,
        'currency' => 'CAD',
    ]);

    expect($plan->exists)->toBeTrue()
        ->and($plan->key)->toBe('starter')
        ->and($plan->price_cents)->toBe(2900);
});

test('SubscriptionPlan key must be unique', function () {
    SubscriptionPlan::factory()->create(['key' => 'pro']);

    expect(fn () => SubscriptionPlan::factory()->create(['key' => 'pro']))
        ->toThrow(QueryException::class);
});

test('SubscriptionPlan limits, features, and metadata cast to array', function () {
    $plan = SubscriptionPlan::factory()->create([
        'limits' => ['api_calls' => 10000],
        'features' => ['webhooks' => true],
        'metadata' => ['internal_note' => 'beta'],
    ]);

    $fresh = $plan->fresh();
    expect($fresh->limits)->toBeArray()
        ->and($fresh->limits['api_calls'])->toBe(10000)
        ->and($fresh->features['webhooks'])->toBeTrue()
        ->and($fresh->metadata['internal_note'])->toBe('beta');
});

test('SubscriptionPlan status helpers work', function () {
    $active = SubscriptionPlan::factory()->create(['status' => SubscriptionPlanStatus::Active]);
    $inactive = SubscriptionPlan::factory()->inactive()->create();

    expect($active->isActive())->toBeTrue()
        ->and($inactive->isActive())->toBeFalse();
});

test('SubscriptionPlan isPublic helper works', function () {
    $public = SubscriptionPlan::factory()->public()->create();
    $private = SubscriptionPlan::factory()->create(['is_public' => false]);

    expect($public->isPublic())->toBeTrue()
        ->and($private->isPublic())->toBeFalse();
});

// ── ClientSubscription ────────────────────────────────────────────────────────

test('ClientSubscription can be created', function () {
    $account = ClientAccount::factory()->create();
    $sub = ClientSubscription::factory()->create(['client_account_id' => $account->id]);

    expect($sub->exists)->toBeTrue()
        ->and($sub->clientAccount->id)->toBe($account->id);
});

test('ClientSubscription belongs to ClientAccount', function () {
    $account = ClientAccount::factory()->create();
    $sub = ClientSubscription::factory()->create(['client_account_id' => $account->id]);

    expect($sub->clientAccount->id)->toBe($account->id);
});

test('ClientSubscription can belong to a SubscriptionPlan', function () {
    $plan = SubscriptionPlan::factory()->create();
    $sub = ClientSubscription::factory()->withPlan()->create(['subscription_plan_id' => $plan->id]);

    expect($sub->subscriptionPlan->id)->toBe($plan->id);
});

test('ClientSubscription subscription_plan_id is nullable', function () {
    $sub = ClientSubscription::factory()->create(['subscription_plan_id' => null]);

    expect($sub->subscription_plan_id)->toBeNull()
        ->and($sub->subscriptionPlan)->toBeNull();
});

test('ClientSubscription metadata casts to array', function () {
    $sub = ClientSubscription::factory()->create([
        'metadata' => ['source' => 'manual'],
    ]);

    expect($sub->fresh()->metadata)->toBeArray()
        ->and($sub->fresh()->metadata['source'])->toBe('manual');
});

test('ClientSubscription status helpers work', function () {
    $trialing = ClientSubscription::factory()->create(['status' => ClientSubscriptionStatus::Trialing]);
    $active = ClientSubscription::factory()->active()->create();
    $cancelled = ClientSubscription::factory()->cancelled()->create();
    $expired = ClientSubscription::factory()->create(['status' => ClientSubscriptionStatus::Expired]);

    expect($trialing->isTrialing())->toBeTrue()
        ->and($active->isActive())->toBeTrue()
        ->and($cancelled->isCancelled())->toBeTrue()
        ->and($expired->isExpired())->toBeTrue();
});

// ── ClientDomain ──────────────────────────────────────────────────────────────

test('ClientDomain can be created', function () {
    $domain = ClientDomain::factory()->create(['domain' => 'example.com']);

    expect($domain->exists)->toBeTrue()
        ->and($domain->domain)->toBe('example.com');
});

test('ClientDomain domain must be unique', function () {
    ClientDomain::factory()->create(['domain' => 'unique.com']);

    expect(fn () => ClientDomain::factory()->create(['domain' => 'unique.com']))
        ->toThrow(QueryException::class);
});

test('ClientDomain belongs to ClientAccount', function () {
    $account = ClientAccount::factory()->create();
    $domain = ClientDomain::factory()->create(['client_account_id' => $account->id]);

    expect($domain->clientAccount->id)->toBe($account->id);
});

test('ClientDomain metadata casts to array', function () {
    $domain = ClientDomain::factory()->create(['metadata' => ['zone_id' => 'abc123']]);

    expect($domain->fresh()->metadata)->toBeArray()
        ->and($domain->fresh()->metadata['zone_id'])->toBe('abc123');
});

test('ClientDomain status helpers work', function () {
    $pending = ClientDomain::factory()->create(['status' => ClientDomainStatus::Pending]);
    $verified = ClientDomain::factory()->verified()->create();
    $primary = ClientDomain::factory()->primary()->create();

    expect($pending->isPending())->toBeTrue()
        ->and($verified->isVerified())->toBeTrue()
        ->and($primary->isPrimary())->toBeTrue()
        ->and($pending->isPrimary())->toBeFalse();
});

// ── ClientSmtpConfig ──────────────────────────────────────────────────────────

test('ClientSmtpConfig can be created', function () {
    $smtp = ClientSmtpConfig::factory()->create([
        'host' => 'smtp.example.com',
        'port' => 587,
        'status' => ClientSmtpStatus::Inactive,
    ]);

    expect($smtp->exists)->toBeTrue()
        ->and($smtp->host)->toBe('smtp.example.com');
});

test('ClientSmtpConfig belongs to ClientAccount', function () {
    $account = ClientAccount::factory()->create();
    $smtp = ClientSmtpConfig::factory()->create(['client_account_id' => $account->id]);

    expect($smtp->clientAccount->id)->toBe($account->id);
});

test('ClientSmtpConfig metadata casts to array', function () {
    $smtp = ClientSmtpConfig::factory()->create(['metadata' => ['provider' => 'sendgrid']]);

    expect($smtp->fresh()->metadata)->toBeArray()
        ->and($smtp->fresh()->metadata['provider'])->toBe('sendgrid');
});

test('ClientSmtpConfig password_encrypted is hidden from array output', function () {
    $smtp = ClientSmtpConfig::factory()->create();

    // Manually set password_encrypted to simulate stored data
    $smtp->getConnection()
        ->table('client_smtp_configs')
        ->where('id', $smtp->id)
        ->update(['password_encrypted' => 'super-secret-password']);

    $fresh = $smtp->fresh();
    $array = $fresh->toArray();

    expect(array_key_exists('password_encrypted', $array))->toBeFalse();
});

test('ClientSmtpConfig maskPassword returns masked string', function () {
    $smtp = ClientSmtpConfig::factory()->create();

    expect($smtp->maskPassword())->toBe('••••••••');
});

test('ClientSmtpConfig status helpers work', function () {
    $active = ClientSmtpConfig::factory()->active()->create();
    $inactive = ClientSmtpConfig::factory()->create(['status' => ClientSmtpStatus::Inactive]);
    $failed = ClientSmtpConfig::factory()->failed()->create();

    expect($active->isActive())->toBeTrue()
        ->and($inactive->isActive())->toBeFalse()
        ->and($failed->isActive())->toBeFalse();
});

// ── RBAC / Seeder ─────────────────────────────────────────────────────────────

beforeEach(function () {
    $this->seed(AdminPermissionSeeder::class);
});

test('AdminPermissionSeeder creates permissions for all Phase 9 resources', function () {
    $resources = [
        'client_account',
        'client_user_membership',
        'subscription_plan',
        'client_subscription',
        'client_domain',
        'client_smtp_config',
    ];
    $actions = ['view_any', 'view', 'create', 'update', 'delete', 'restore', 'force_delete'];

    foreach ($resources as $resource) {
        foreach ($actions as $action) {
            $name = "{$action}:{$resource}";
            expect(Permission::where('name', $name)->exists())->toBeTrue("Permission '{$name}' missing");
        }
    }
});

test('super_admin can manage all Phase 9 resources', function () {
    $superAdmin = User::factory()->create();
    $superAdmin->assignRole('super_admin');

    $account = ClientAccount::factory()->create();
    $plan = SubscriptionPlan::factory()->create();

    expect(Gate::forUser($superAdmin)->allows('viewAny', ClientAccount::class))->toBeTrue()
        ->and(Gate::forUser($superAdmin)->allows('create', ClientAccount::class))->toBeTrue()
        ->and(Gate::forUser($superAdmin)->allows('update', $account))->toBeTrue()
        ->and(Gate::forUser($superAdmin)->allows('forceDelete', $account))->toBeTrue()
        ->and(Gate::forUser($superAdmin)->allows('create', SubscriptionPlan::class))->toBeTrue()
        ->and(Gate::forUser($superAdmin)->allows('forceDelete', $plan))->toBeTrue();
});

test('admin can view and manage ClientAccount but not forceDelete', function () {
    $admin = User::factory()->create();
    $admin->assignRole('admin');
    $account = ClientAccount::factory()->create();

    expect(Gate::forUser($admin)->allows('viewAny', ClientAccount::class))->toBeTrue()
        ->and(Gate::forUser($admin)->allows('view', $account))->toBeTrue()
        ->and(Gate::forUser($admin)->allows('create', ClientAccount::class))->toBeTrue()
        ->and(Gate::forUser($admin)->allows('update', $account))->toBeTrue()
        ->and(Gate::forUser($admin)->allows('delete', $account))->toBeTrue()
        ->and(Gate::forUser($admin)->allows('forceDelete', $account))->toBeFalse();
});

test('operator can only view Phase 9 resources, not write', function () {
    $operator = User::factory()->create();
    $operator->assignRole('operator');
    $account = ClientAccount::factory()->create();
    $plan = SubscriptionPlan::factory()->create();

    expect(Gate::forUser($operator)->allows('viewAny', ClientAccount::class))->toBeTrue()
        ->and(Gate::forUser($operator)->allows('view', $account))->toBeTrue()
        ->and(Gate::forUser($operator)->allows('create', ClientAccount::class))->toBeFalse()
        ->and(Gate::forUser($operator)->allows('update', $account))->toBeFalse()
        ->and(Gate::forUser($operator)->allows('create', SubscriptionPlan::class))->toBeFalse()
        ->and(Gate::forUser($operator)->allows('update', $plan))->toBeFalse();
});

test('viewer can only view Phase 9 resources', function () {
    $viewer = User::factory()->create();
    $viewer->assignRole('viewer');
    $account = ClientAccount::factory()->create();
    $smtp = ClientSmtpConfig::factory()->create();

    expect(Gate::forUser($viewer)->allows('viewAny', ClientAccount::class))->toBeTrue()
        ->and(Gate::forUser($viewer)->allows('view', $account))->toBeTrue()
        ->and(Gate::forUser($viewer)->allows('create', ClientAccount::class))->toBeFalse()
        ->and(Gate::forUser($viewer)->allows('delete', $account))->toBeFalse()
        ->and(Gate::forUser($viewer)->allows('create', ClientSmtpConfig::class))->toBeFalse()
        ->and(Gate::forUser($viewer)->allows('update', $smtp))->toBeFalse();
});

test('unauthenticated user cannot access Phase 9 resources', function () {
    $account = ClientAccount::factory()->create();

    $guest = new User(['id' => null]);

    expect(Gate::forUser($guest)->allows('viewAny', ClientAccount::class))->toBeFalse()
        ->and(Gate::forUser($guest)->allows('view', $account))->toBeFalse();
});

// ── Regression: existing app-scoped tests unaffected ─────────────────────────

test('StudioApp without client_account_id still works', function () {
    $app = StudioApp::factory()->create(['client_account_id' => null]);

    expect($app->exists)->toBeTrue()
        ->and($app->client_account_id)->toBeNull()
        ->and($app->clientAccount)->toBeNull();
});

test('existing StudioApp API tests not broken by Phase 9 changes', function () {
    $app = StudioApp::factory()->create(['client_account_id' => null]);
    $key = AppKey::factory()->create(['studio_app_id' => $app->id]);

    expect($app->appKeys)->toHaveCount(1)
        ->and($key->studioApp->id)->toBe($app->id);
});
