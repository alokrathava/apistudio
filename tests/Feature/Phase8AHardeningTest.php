<?php

use App\Enums\DynamicFieldType;
use App\Enums\StudioAppStatus;
use App\Models\AppUserMembership;
use App\Models\DynamicEntity;
use App\Models\DynamicField;
use App\Models\MediaItem;
use App\Models\StudioApp;
use App\Models\User;
use App\Services\DynamicRecordValidator;
use App\Services\PayloadRedactor;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;

uses(RefreshDatabase::class);

// ─── API Response Shape ───────────────────────────────────────────────────────

test('status endpoint returns success wrapper', function () {
    $app = StudioApp::factory()->create();

    $this->getJson("/api/{$app->api_namespace}/status")
        ->assertOk()
        ->assertJsonPath('success', true)
        ->assertJsonStructure(['success', 'data']);
});

test('settings endpoint returns success wrapper', function () {
    $app = StudioApp::factory()->create();

    $this->getJson("/api/{$app->api_namespace}/settings")
        ->assertOk()
        ->assertJsonPath('success', true)
        ->assertJsonStructure(['success', 'data']);
});

test('feature-flags endpoint returns success wrapper', function () {
    $app = StudioApp::factory()->create();

    $this->getJson("/api/{$app->api_namespace}/feature-flags")
        ->assertOk()
        ->assertJsonPath('success', true)
        ->assertJsonStructure(['success', 'data']);
});

test('error response has consistent shape', function () {
    $response = $this->getJson('/api/nonexistent-app/status');

    $response->assertNotFound()
        ->assertJsonPath('success', false)
        ->assertJsonStructure(['success', 'message']);
});

test('validation error response includes errors key', function () {
    $app = StudioApp::factory()->create();

    $response = $this->postJson("/api/{$app->api_namespace}/auth/login", [
        'email' => 'not-an-email',
        'password' => '',
    ]);

    $response->assertUnprocessable()
        ->assertJsonStructure(['message', 'errors']);
});

// ─── Middleware Error Codes ───────────────────────────────────────────────────

test('disabled app returns 403 with APP_DISABLED code', function () {
    $app = StudioApp::factory()->disabled()->create();

    $this->getJson("/api/{$app->api_namespace}/settings")
        ->assertForbidden()
        ->assertJsonPath('success', false)
        ->assertJsonPath('code', 'APP_DISABLED');
});

test('inactive app returns 403 with APP_INACTIVE code', function () {
    $app = StudioApp::factory()->inactive()->create();

    $this->getJson("/api/{$app->api_namespace}/settings")
        ->assertForbidden()
        ->assertJsonPath('success', false)
        ->assertJsonPath('code', 'APP_INACTIVE');
});

test('maintenance app returns 503 with APP_MAINTENANCE code', function () {
    $app = StudioApp::factory()->create(['status' => StudioAppStatus::Maintenance]);

    $this->getJson("/api/{$app->api_namespace}/settings")
        ->assertStatus(503)
        ->assertJsonPath('success', false)
        ->assertJsonPath('code', 'APP_MAINTENANCE');
});

test('archived app returns 410 with APP_ARCHIVED code', function () {
    $app = StudioApp::factory()->archived()->create();

    $this->getJson("/api/{$app->api_namespace}/settings")
        ->assertStatus(410)
        ->assertJsonPath('success', false)
        ->assertJsonPath('code', 'APP_ARCHIVED');
});

test('status endpoint still works for maintenance app', function () {
    $app = StudioApp::factory()->create(['status' => StudioAppStatus::Maintenance]);

    $this->getJson("/api/{$app->api_namespace}/status")
        ->assertOk()
        ->assertJsonPath('data.maintenance', true);
});

test('inactive membership returns 403 with MEMBERSHIP_INACTIVE code', function () {
    $app = StudioApp::factory()->create();
    $user = User::factory()->create();
    AppUserMembership::factory()->suspended()->for($app, 'studioApp')->for($user)->create();

    $token = $user->createToken($app->api_namespace)->plainTextToken;

    $this->withToken($token)->getJson("/api/{$app->api_namespace}/auth/me")
        ->assertForbidden()
        ->assertJsonPath('code', 'MEMBERSHIP_INACTIVE');
});

// ─── Root Route Redirects to Admin ───────────────────────────────────────────

test('root route redirects to /admin', function () {
    $this->get('/')->assertRedirect('/admin');
});

// ─── Sensitive Data — PayloadRedactor ────────────────────────────────────────

test('PayloadRedactor redacts key_hash', function () {
    $payload = ['key_hash' => 'abc123hash', 'name' => 'Test Key'];
    $result = PayloadRedactor::redact($payload);

    expect($result['key_hash'])->toBe('[REDACTED]')
        ->and($result['name'])->toBe('Test Key');
});

test('PayloadRedactor redacts nested key_hash', function () {
    $payload = ['key_info' => ['key_hash' => 'abc123hash', 'prefix' => 'ask_abc']];
    $result = PayloadRedactor::redact($payload);

    expect($result['key_info']['key_hash'])->toBe('[REDACTED]')
        ->and($result['key_info']['prefix'])->toBe('ask_abc');
});

test('API response does not expose key_hash', function () {
    $app = StudioApp::factory()->create();
    $user = User::factory()->create();
    AppUserMembership::factory()->for($app, 'studioApp')->for($user)->create();

    $token = $user->createToken($app->api_namespace)->plainTextToken;

    $response = $this->withToken($token)->getJson("/api/{$app->api_namespace}/auth/me");

    $responseContent = json_encode($response->json());
    expect($responseContent)->not->toContain('key_hash');
});

// ─── Dynamic media_id Validation ─────────────────────────────────────────────

test('media_id field accepts valid same-app active media item', function () {
    $app = StudioApp::factory()->create();
    $user = User::factory()->create();
    AppUserMembership::factory()->for($app, 'studioApp')->for($user)->create();
    $token = $user->createToken($app->api_namespace)->plainTextToken;

    $media = MediaItem::factory()->for($app, 'studioApp')->create(['archived_at' => null]);

    $entity = DynamicEntity::factory()->for($app, 'studioApp')->create([
        'is_enabled' => true,
        'is_public' => false,
        'allow_create' => true,
        'allow_read' => true,
        'allow_update' => true,
        'allow_delete' => true,
    ]);

    DynamicField::factory()->for($entity, 'dynamicEntity')->create([
        'key' => 'image_id',
        'label' => 'Image',
        'type' => DynamicFieldType::MediaId,
        'is_required' => false,
    ]);

    $this->withToken($token)
        ->postJson("/api/{$app->api_namespace}/entities/{$entity->api_path}", [
            'image_id' => $media->id,
        ])
        ->assertCreated();
});

test('media_id field rejects missing media item', function () {
    $app = StudioApp::factory()->create();
    $user = User::factory()->create();
    AppUserMembership::factory()->for($app, 'studioApp')->for($user)->create();
    $token = $user->createToken($app->api_namespace)->plainTextToken;

    $entity = DynamicEntity::factory()->for($app, 'studioApp')->create([
        'is_enabled' => true,
        'allow_create' => true,
        'allow_read' => true,
        'allow_update' => true,
        'allow_delete' => true,
    ]);

    DynamicField::factory()->for($entity, 'dynamicEntity')->create([
        'key' => 'image_id',
        'label' => 'Image',
        'type' => DynamicFieldType::MediaId,
        'is_required' => false,
    ]);

    $this->withToken($token)
        ->postJson("/api/{$app->api_namespace}/entities/{$entity->api_path}", [
            'image_id' => 99999,
        ])
        ->assertUnprocessable()
        ->assertJsonStructure(['errors']);
});

test('media_id field rejects media item from another app', function () {
    $appA = StudioApp::factory()->create();
    $appB = StudioApp::factory()->create();
    $user = User::factory()->create();
    AppUserMembership::factory()->for($appA, 'studioApp')->for($user)->create();
    $token = $user->createToken($appA->api_namespace)->plainTextToken;

    $mediaFromAppB = MediaItem::factory()->for($appB, 'studioApp')->create(['archived_at' => null]);

    $entity = DynamicEntity::factory()->for($appA, 'studioApp')->create([
        'is_enabled' => true,
        'allow_create' => true,
        'allow_read' => true,
        'allow_update' => true,
        'allow_delete' => true,
    ]);

    DynamicField::factory()->for($entity, 'dynamicEntity')->create([
        'key' => 'image_id',
        'label' => 'Image',
        'type' => DynamicFieldType::MediaId,
        'is_required' => false,
    ]);

    $this->withToken($token)
        ->postJson("/api/{$appA->api_namespace}/entities/{$entity->api_path}", [
            'image_id' => $mediaFromAppB->id,
        ])
        ->assertUnprocessable()
        ->assertJsonStructure(['errors']);
});

test('media_id field rejects archived media item', function () {
    $app = StudioApp::factory()->create();
    $user = User::factory()->create();
    AppUserMembership::factory()->for($app, 'studioApp')->for($user)->create();
    $token = $user->createToken($app->api_namespace)->plainTextToken;

    $archivedMedia = MediaItem::factory()->for($app, 'studioApp')->archived()->create();

    $entity = DynamicEntity::factory()->for($app, 'studioApp')->create([
        'is_enabled' => true,
        'allow_create' => true,
        'allow_read' => true,
        'allow_update' => true,
        'allow_delete' => true,
    ]);

    DynamicField::factory()->for($entity, 'dynamicEntity')->create([
        'key' => 'image_id',
        'label' => 'Image',
        'type' => DynamicFieldType::MediaId,
        'is_required' => false,
    ]);

    $this->withToken($token)
        ->postJson("/api/{$app->api_namespace}/entities/{$entity->api_path}", [
            'image_id' => $archivedMedia->id,
        ])
        ->assertUnprocessable()
        ->assertJsonStructure(['errors']);
});

// ─── App-Scoped Isolation ─────────────────────────────────────────────────────

test('app A membership cannot access app B protected routes', function () {
    $appA = StudioApp::factory()->create();
    $appB = StudioApp::factory()->create();
    $user = User::factory()->create();
    AppUserMembership::factory()->for($appA, 'studioApp')->for($user)->create();

    $token = $user->createToken($appA->api_namespace)->plainTextToken;

    $this->withToken($token)
        ->getJson("/api/{$appB->api_namespace}/auth/me")
        ->assertForbidden();
});

test('app A media items are not accessible via app B namespace', function () {
    $appA = StudioApp::factory()->create();
    $appB = StudioApp::factory()->create();
    $user = User::factory()->create();
    AppUserMembership::factory()->for($appB, 'studioApp')->for($user)->create();

    $token = $user->createToken($appB->api_namespace)->plainTextToken;

    $mediaFromAppA = MediaItem::factory()->for($appA, 'studioApp')->create(['visibility' => 'public', 'archived_at' => null]);

    $this->withToken($token)
        ->getJson("/api/{$appB->api_namespace}/media/{$mediaFromAppA->id}")
        ->assertNotFound();
});

test('app A dynamic entity records are not accessible via app B namespace', function () {
    $appA = StudioApp::factory()->create();
    $appB = StudioApp::factory()->create();
    $user = User::factory()->create();
    AppUserMembership::factory()->for($appB, 'studioApp')->for($user)->create();

    $token = $user->createToken($appB->api_namespace)->plainTextToken;

    $entityA = DynamicEntity::factory()->for($appA, 'studioApp')->create([
        'is_enabled' => true,
        'is_public' => true,
        'allow_read' => true,
    ]);

    $this->withToken($token)
        ->getJson("/api/{$appB->api_namespace}/entities/{$entityA->api_path}")
        ->assertNotFound();
});

// ─── DynamicRecordValidator unit tests ───────────────────────────────────────

test('DynamicRecordValidator rejects media_id from wrong app', function () {
    $appA = StudioApp::factory()->create();
    $appB = StudioApp::factory()->create();

    $mediaFromAppA = MediaItem::factory()->for($appA, 'studioApp')->create(['archived_at' => null]);

    $entity = DynamicEntity::factory()->for($appB, 'studioApp')->create();

    $field = DynamicField::factory()->for($entity, 'dynamicEntity')->create([
        'key' => 'cover',
        'label' => 'Cover',
        'type' => DynamicFieldType::MediaId,
        'is_required' => false,
    ]);

    $validator = app(DynamicRecordValidator::class);

    expect(fn () => $validator->validate(['cover' => $mediaFromAppA->id], collect([$field]), studioApp: $appB))
        ->toThrow(ValidationException::class);
});

test('DynamicRecordValidator accepts media_id from same app', function () {
    $app = StudioApp::factory()->create();

    $media = MediaItem::factory()->for($app, 'studioApp')->create(['archived_at' => null]);

    $entity = DynamicEntity::factory()->for($app, 'studioApp')->create();

    $field = DynamicField::factory()->for($entity, 'dynamicEntity')->create([
        'key' => 'cover',
        'label' => 'Cover',
        'type' => DynamicFieldType::MediaId,
        'is_required' => false,
    ]);

    $validator = app(DynamicRecordValidator::class);

    $result = $validator->validate(['cover' => $media->id], collect([$field]), studioApp: $app);

    expect($result['cover'])->toBe($media->id);
});

test('DynamicRecordValidator rejects archived media_id', function () {
    $app = StudioApp::factory()->create();

    $archivedMedia = MediaItem::factory()->for($app, 'studioApp')->archived()->create();

    $entity = DynamicEntity::factory()->for($app, 'studioApp')->create();

    $field = DynamicField::factory()->for($entity, 'dynamicEntity')->create([
        'key' => 'cover',
        'label' => 'Cover',
        'type' => DynamicFieldType::MediaId,
        'is_required' => false,
    ]);

    $validator = app(DynamicRecordValidator::class);

    expect(fn () => $validator->validate(['cover' => $archivedMedia->id], collect([$field]), studioApp: $app))
        ->toThrow(ValidationException::class);
});
