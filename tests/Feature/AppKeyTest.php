<?php

use App\Models\AppKey;
use App\Models\StudioApp;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('app key stores hashed key not raw key', function () {
    $keyData = AppKey::generateKey();

    $appKey = AppKey::factory()->create([
        'key_prefix' => $keyData['prefix'],
        'key_hash' => $keyData['hash'],
    ]);

    expect($appKey->key_hash)->toBe($keyData['hash'])
        ->and($appKey->key_hash)->not->toBe($keyData['rawKey'])
        ->and($appKey->key_hash)->toHaveLength(64); // SHA-256 hex
});

test('app key generates prefix hash and raw key correctly', function () {
    $keyData = AppKey::generateKey();

    expect($keyData['rawKey'])->toStartWith('ask_')
        ->and($keyData['prefix'])->toBe(substr($keyData['rawKey'], 0, 12))
        ->and($keyData['hash'])->toBe(hash('sha256', $keyData['rawKey']));
});

test('app key belongs to a studio app', function () {
    $app = StudioApp::factory()->create();
    $key = AppKey::factory()->forApp($app)->create();

    expect($key->studioApp)->toBeInstanceOf(StudioApp::class)
        ->and($key->studioApp->id)->toBe($app->id);
});

test('app key can be revoked', function () {
    $key = AppKey::factory()->create();

    expect($key->isRevoked())->toBeFalse();

    $key->revoke();

    expect($key->fresh()->isRevoked())->toBeTrue()
        ->and($key->fresh()->revoked_at)->not->toBeNull();
});

test('app key is not active when revoked', function () {
    $key = AppKey::factory()->revoked()->create();

    expect($key->isRevoked())->toBeTrue()
        ->and($key->isActive())->toBeFalse();
});

test('app key expiry can be detected', function () {
    $expiredKey = AppKey::factory()->expired()->create();
    $activeKey = AppKey::factory()->expiresIn(30)->create();
    $noExpiryKey = AppKey::factory()->create();

    expect($expiredKey->isExpired())->toBeTrue()
        ->and($expiredKey->isActive())->toBeFalse()
        ->and($activeKey->isExpired())->toBeFalse()
        ->and($activeKey->isActive())->toBeTrue()
        ->and($noExpiryKey->isExpired())->toBeFalse()
        ->and($noExpiryKey->isActive())->toBeTrue();
});

test('app key abilities are cast to array', function () {
    $key = AppKey::factory()->create(['abilities' => ['read', 'write']]);

    expect($key->abilities)->toBeArray()
        ->and($key->abilities)->toContain('read')
        ->and($key->abilities)->toContain('write');
});

test('app key is deleted when its studio app is deleted', function () {
    $app = StudioApp::factory()->create();
    $key = AppKey::factory()->forApp($app)->create();

    $app->forceDelete();

    expect(AppKey::find($key->id))->toBeNull();
});

test('app key key_hash must be unique', function () {
    $keyData = AppKey::generateKey();

    AppKey::factory()->create(['key_hash' => $keyData['hash']]);

    expect(fn () => AppKey::factory()->create(['key_hash' => $keyData['hash']]))
        ->toThrow(\Illuminate\Database\QueryException::class);
});
