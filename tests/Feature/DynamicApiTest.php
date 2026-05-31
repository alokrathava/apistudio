<?php

use App\Models\AppUserMembership;
use App\Models\DynamicEntity;
use App\Models\DynamicField;
use App\Models\DynamicRecord;
use App\Models\StudioApp;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

// --- Helpers ---

function makeDynamicMember(StudioApp $app): array
{
    $user = User::factory()->create();
    AppUserMembership::factory()->for($app, 'studioApp')->for($user)->create();
    $token = $user->createToken($app->api_namespace)->plainTextToken;

    return [$user, $token];
}

function makeEnabledEntity(StudioApp $app, array $overrides = []): DynamicEntity
{
    return DynamicEntity::factory()->for($app, 'studioApp')->create(array_merge([
        'is_enabled' => true,
        'is_public' => false,
        'allow_create' => true,
        'allow_read' => true,
        'allow_update' => true,
        'allow_delete' => true,
    ], $overrides));
}

// --- GET /entities ---

test('authenticated member can list entities', function () {
    $app = StudioApp::factory()->create();
    [, $token] = makeDynamicMember($app);
    makeEnabledEntity($app);

    $response = $this->withToken($token)->getJson("/api/{$app->api_namespace}/entities");

    $response->assertOk()->assertJsonStructure(['data']);
    expect(count($response->json('data')))->toBe(1);
});

test('unauthenticated user only sees public entities', function () {
    $app = StudioApp::factory()->create();
    makeEnabledEntity($app, ['is_public' => false, 'slug' => 'private', 'api_path' => 'private']);
    makeEnabledEntity($app, ['is_public' => true, 'slug' => 'public', 'api_path' => 'public']);

    $response = $this->getJson("/api/{$app->api_namespace}/entities");

    $response->assertOk();
    expect(count($response->json('data')))->toBe(1)
        ->and($response->json('data.0.api_path'))->toBe('public');
});

test('disabled entity is hidden from entity list', function () {
    $app = StudioApp::factory()->create();
    [, $token] = makeDynamicMember($app);
    makeEnabledEntity($app, ['is_enabled' => false]);

    $response = $this->withToken($token)->getJson("/api/{$app->api_namespace}/entities");

    $response->assertOk();
    expect(count($response->json('data')))->toBe(0);
});

// --- GET /entities/{entity}/schema ---

test('schema returns fields for correct app and entity', function () {
    $app = StudioApp::factory()->create();
    [, $token] = makeDynamicMember($app);
    $entity = makeEnabledEntity($app);
    DynamicField::factory()->for($entity, 'dynamicEntity')->create(['key' => 'title', 'type' => 'string']);

    $response = $this->withToken($token)->getJson("/api/{$app->api_namespace}/entities/{$entity->api_path}/schema");

    $response->assertOk()
        ->assertJsonStructure(['data' => ['entity', 'fields']]);
    expect(count($response->json('data.fields')))->toBe(1)
        ->and($response->json('data.fields.0.key'))->toBe('title');
});

test('private entity schema requires auth', function () {
    $app = StudioApp::factory()->create();
    $entity = makeEnabledEntity($app, ['is_public' => false]);

    $this->getJson("/api/{$app->api_namespace}/entities/{$entity->api_path}/schema")
        ->assertUnauthorized();
});

test('public entity schema is accessible without auth', function () {
    $app = StudioApp::factory()->create();
    $entity = makeEnabledEntity($app, ['is_public' => true]);

    $this->getJson("/api/{$app->api_namespace}/entities/{$entity->api_path}/schema")
        ->assertOk();
});

test('schema for unknown entity returns 404', function () {
    $app = StudioApp::factory()->create();
    [, $token] = makeDynamicMember($app);

    $this->withToken($token)->getJson("/api/{$app->api_namespace}/entities/nonexistent/schema")
        ->assertNotFound();
});

// --- GET /entities/{entity} (record list) ---

test('public entity can be read without auth', function () {
    $app = StudioApp::factory()->create();
    $entity = makeEnabledEntity($app, ['is_public' => true]);
    DynamicRecord::factory()->for($app, 'studioApp')->for($entity, 'dynamicEntity')->published()->create();

    $this->getJson("/api/{$app->api_namespace}/entities/{$entity->api_path}")
        ->assertOk();
});

test('private entity cannot be read without auth', function () {
    $app = StudioApp::factory()->create();
    $entity = makeEnabledEntity($app, ['is_public' => false]);

    $this->getJson("/api/{$app->api_namespace}/entities/{$entity->api_path}")
        ->assertUnauthorized();
});

test('private entity can be read with active membership', function () {
    $app = StudioApp::factory()->create();
    [, $token] = makeDynamicMember($app);
    $entity = makeEnabledEntity($app, ['is_public' => false]);

    $this->withToken($token)->getJson("/api/{$app->api_namespace}/entities/{$entity->api_path}")
        ->assertOk();
});

test('list excludes archived records', function () {
    $app = StudioApp::factory()->create();
    [, $token] = makeDynamicMember($app);
    $entity = makeEnabledEntity($app);
    DynamicRecord::factory()->for($app, 'studioApp')->for($entity, 'dynamicEntity')->published()->create();
    DynamicRecord::factory()->for($app, 'studioApp')->for($entity, 'dynamicEntity')->archived()->create();

    $response = $this->withToken($token)->getJson("/api/{$app->api_namespace}/entities/{$entity->api_path}");

    $response->assertOk();
    expect($response->json('meta.total'))->toBe(1);
});

test('allow_read false blocks GET list', function () {
    $app = StudioApp::factory()->create();
    [, $token] = makeDynamicMember($app);
    $entity = makeEnabledEntity($app, ['allow_read' => false, 'is_public' => true]);

    $this->withToken($token)->getJson("/api/{$app->api_namespace}/entities/{$entity->api_path}")
        ->assertForbidden();
});

test('cross-app entity access is blocked on list', function () {
    $app1 = StudioApp::factory()->create();
    $app2 = StudioApp::factory()->create();
    [, $token] = makeDynamicMember($app1);
    $entity = makeEnabledEntity($app2, ['is_public' => true]);

    $this->withToken($token)->getJson("/api/{$app1->api_namespace}/entities/{$entity->api_path}")
        ->assertNotFound();
});

// --- POST /entities/{entity} ---

test('authenticated active member can create dynamic record', function () {
    $app = StudioApp::factory()->create();
    [$user, $token] = makeDynamicMember($app);
    $entity = makeEnabledEntity($app);
    DynamicField::factory()->for($entity, 'dynamicEntity')->create(['key' => 'title', 'type' => 'string', 'is_required' => true]);

    $response = $this->withToken($token)->postJson("/api/{$app->api_namespace}/entities/{$entity->api_path}", [
        'title' => 'My Product',
    ]);

    $response->assertCreated()
        ->assertJsonPath('success', true)
        ->assertJsonStructure(['data' => ['uuid', 'data', 'status']]);
    expect($response->json('data.data.title'))->toBe('My Product');
});

test('create validates required fields', function () {
    $app = StudioApp::factory()->create();
    [, $token] = makeDynamicMember($app);
    $entity = makeEnabledEntity($app);
    DynamicField::factory()->for($entity, 'dynamicEntity')->create(['key' => 'title', 'type' => 'string', 'is_required' => true]);

    $this->withToken($token)->postJson("/api/{$app->api_namespace}/entities/{$entity->api_path}", [])
        ->assertUnprocessable();
});

test('create rejects wrong types', function () {
    $app = StudioApp::factory()->create();
    [, $token] = makeDynamicMember($app);
    $entity = makeEnabledEntity($app);
    DynamicField::factory()->for($entity, 'dynamicEntity')->create(['key' => 'count', 'type' => 'integer', 'is_required' => true]);

    $this->withToken($token)->postJson("/api/{$app->api_namespace}/entities/{$entity->api_path}", ['count' => 'not-a-number'])
        ->assertUnprocessable();
});

test('create validates email fields', function () {
    $app = StudioApp::factory()->create();
    [, $token] = makeDynamicMember($app);
    $entity = makeEnabledEntity($app);
    DynamicField::factory()->for($entity, 'dynamicEntity')->create(['key' => 'email', 'type' => 'email', 'is_required' => true]);

    $this->withToken($token)->postJson("/api/{$app->api_namespace}/entities/{$entity->api_path}", ['email' => 'invalid-email'])
        ->assertUnprocessable();
});

test('create validates url fields', function () {
    $app = StudioApp::factory()->create();
    [, $token] = makeDynamicMember($app);
    $entity = makeEnabledEntity($app);
    DynamicField::factory()->for($entity, 'dynamicEntity')->create(['key' => 'website', 'type' => 'url', 'is_required' => true]);

    $this->withToken($token)->postJson("/api/{$app->api_namespace}/entities/{$entity->api_path}", ['website' => 'not-a-url'])
        ->assertUnprocessable();
});

test('create validates enum options', function () {
    $app = StudioApp::factory()->create();
    [, $token] = makeDynamicMember($app);
    $entity = makeEnabledEntity($app);
    DynamicField::factory()->for($entity, 'dynamicEntity')->create(['key' => 'color', 'type' => 'enum', 'options' => ['red', 'blue'], 'is_required' => true]);

    $this->withToken($token)->postJson("/api/{$app->api_namespace}/entities/{$entity->api_path}", ['color' => 'green'])
        ->assertUnprocessable();
});

test('create accepts valid enum option', function () {
    $app = StudioApp::factory()->create();
    [, $token] = makeDynamicMember($app);
    $entity = makeEnabledEntity($app);
    DynamicField::factory()->for($entity, 'dynamicEntity')->create(['key' => 'color', 'type' => 'enum', 'options' => ['red', 'blue'], 'is_required' => true]);

    $this->withToken($token)->postJson("/api/{$app->api_namespace}/entities/{$entity->api_path}", ['color' => 'red'])
        ->assertCreated();
});

test('create enforces unique field per app and entity', function () {
    $app = StudioApp::factory()->create();
    [, $token] = makeDynamicMember($app);
    $entity = makeEnabledEntity($app);
    DynamicField::factory()->for($entity, 'dynamicEntity')->create(['key' => 'sku', 'type' => 'string', 'is_unique' => true]);

    $this->withToken($token)->postJson("/api/{$app->api_namespace}/entities/{$entity->api_path}", ['sku' => 'ABC123'])
        ->assertCreated();

    $this->withToken($token)->postJson("/api/{$app->api_namespace}/entities/{$entity->api_path}", ['sku' => 'ABC123'])
        ->assertUnprocessable();
});

test('create applies default values for missing optional fields', function () {
    $app = StudioApp::factory()->create();
    [, $token] = makeDynamicMember($app);
    $entity = makeEnabledEntity($app);
    DynamicField::factory()->for($entity, 'dynamicEntity')->create([
        'key' => 'status',
        'type' => 'string',
        'is_required' => false,
        'default_value' => ['value' => 'active'],
    ]);

    $response = $this->withToken($token)->postJson("/api/{$app->api_namespace}/entities/{$entity->api_path}", []);

    $response->assertCreated();
    expect($response->json('data.data.status'))->toBe('active');
});

test('allow_create false blocks POST', function () {
    $app = StudioApp::factory()->create();
    [, $token] = makeDynamicMember($app);
    $entity = makeEnabledEntity($app, ['allow_create' => false]);

    $this->withToken($token)->postJson("/api/{$app->api_namespace}/entities/{$entity->api_path}", [])
        ->assertForbidden();
});

test('unauthenticated user cannot create dynamic record', function () {
    $app = StudioApp::factory()->create();
    $entity = makeEnabledEntity($app, ['is_public' => true]);

    $this->postJson("/api/{$app->api_namespace}/entities/{$entity->api_path}", [])
        ->assertUnauthorized();
});

test('disabled entity blocks create', function () {
    $app = StudioApp::factory()->create();
    [, $token] = makeDynamicMember($app);
    $entity = makeEnabledEntity($app, ['is_enabled' => false]);

    $this->withToken($token)->postJson("/api/{$app->api_namespace}/entities/{$entity->api_path}", [])
        ->assertNotFound();
});

// --- GET /entities/{entity}/{record} ---

test('can read single record', function () {
    $app = StudioApp::factory()->create();
    [, $token] = makeDynamicMember($app);
    $entity = makeEnabledEntity($app);
    $record = DynamicRecord::factory()->for($app, 'studioApp')->for($entity, 'dynamicEntity')->published()->create();

    $response = $this->withToken($token)->getJson("/api/{$app->api_namespace}/entities/{$entity->api_path}/{$record->uuid}");

    $response->assertOk()->assertJsonPath('data.uuid', $record->uuid);
});

test('archived record cannot be read by default', function () {
    $app = StudioApp::factory()->create();
    [, $token] = makeDynamicMember($app);
    $entity = makeEnabledEntity($app);
    $record = DynamicRecord::factory()->for($app, 'studioApp')->for($entity, 'dynamicEntity')->archived()->create();

    $this->withToken($token)->getJson("/api/{$app->api_namespace}/entities/{$entity->api_path}/{$record->uuid}")
        ->assertNotFound();
});

test('cross-app record access is blocked on show', function () {
    $app1 = StudioApp::factory()->create();
    $app2 = StudioApp::factory()->create();
    [, $token] = makeDynamicMember($app1);
    $entity2 = makeEnabledEntity($app2, ['is_public' => true]);
    $record = DynamicRecord::factory()->for($app2, 'studioApp')->for($entity2, 'dynamicEntity')->published()->create();

    $this->withToken($token)->getJson("/api/{$app1->api_namespace}/entities/{$entity2->api_path}/{$record->uuid}")
        ->assertNotFound();
});

test('record from different entity returns not found', function () {
    $app = StudioApp::factory()->create();
    [, $token] = makeDynamicMember($app);
    $entity1 = makeEnabledEntity($app, ['slug' => 'e1', 'api_path' => 'e1']);
    $entity2 = makeEnabledEntity($app, ['slug' => 'e2', 'api_path' => 'e2']);
    $record = DynamicRecord::factory()->for($app, 'studioApp')->for($entity1, 'dynamicEntity')->published()->create();

    $this->withToken($token)->getJson("/api/{$app->api_namespace}/entities/{$entity2->api_path}/{$record->uuid}")
        ->assertNotFound();
});

test('unknown record returns 404', function () {
    $app = StudioApp::factory()->create();
    [, $token] = makeDynamicMember($app);
    $entity = makeEnabledEntity($app);

    $this->withToken($token)->getJson("/api/{$app->api_namespace}/entities/{$entity->api_path}/00000000-0000-0000-0000-000000000000")
        ->assertNotFound();
});

// --- PATCH /entities/{entity}/{record} ---

test('update modifies allowed fields', function () {
    $app = StudioApp::factory()->create();
    [, $token] = makeDynamicMember($app);
    $entity = makeEnabledEntity($app);
    DynamicField::factory()->for($entity, 'dynamicEntity')->create(['key' => 'title', 'type' => 'string']);
    $record = DynamicRecord::factory()->for($app, 'studioApp')->for($entity, 'dynamicEntity')->create(['data' => ['title' => 'Old']]);

    $response = $this->withToken($token)->patchJson("/api/{$app->api_namespace}/entities/{$entity->api_path}/{$record->uuid}", [
        'title' => 'New',
    ]);

    $response->assertOk();
    expect($record->fresh()->data['title'])->toBe('New');
});

test('update rejects invalid field values', function () {
    $app = StudioApp::factory()->create();
    [, $token] = makeDynamicMember($app);
    $entity = makeEnabledEntity($app);
    DynamicField::factory()->for($entity, 'dynamicEntity')->create(['key' => 'age', 'type' => 'integer', 'is_required' => true]);
    $record = DynamicRecord::factory()->for($app, 'studioApp')->for($entity, 'dynamicEntity')->create(['data' => ['age' => 25]]);

    $this->withToken($token)->patchJson("/api/{$app->api_namespace}/entities/{$entity->api_path}/{$record->uuid}", [
        'age' => 'not-a-number',
    ])->assertUnprocessable();
});

test('allow_update false blocks PATCH', function () {
    $app = StudioApp::factory()->create();
    [, $token] = makeDynamicMember($app);
    $entity = makeEnabledEntity($app, ['allow_update' => false]);
    $record = DynamicRecord::factory()->for($app, 'studioApp')->for($entity, 'dynamicEntity')->create();

    $this->withToken($token)->patchJson("/api/{$app->api_namespace}/entities/{$entity->api_path}/{$record->uuid}", [])
        ->assertForbidden();
});

// --- DELETE /entities/{entity}/{record} ---

test('delete archives record', function () {
    $app = StudioApp::factory()->create();
    [, $token] = makeDynamicMember($app);
    $entity = makeEnabledEntity($app);
    $record = DynamicRecord::factory()->for($app, 'studioApp')->for($entity, 'dynamicEntity')->published()->create();

    $this->withToken($token)->deleteJson("/api/{$app->api_namespace}/entities/{$entity->api_path}/{$record->uuid}")
        ->assertOk();

    expect($record->fresh()->isArchived())->toBeTrue();
});

test('allow_delete false blocks DELETE', function () {
    $app = StudioApp::factory()->create();
    [, $token] = makeDynamicMember($app);
    $entity = makeEnabledEntity($app, ['allow_delete' => false]);
    $record = DynamicRecord::factory()->for($app, 'studioApp')->for($entity, 'dynamicEntity')->published()->create();

    $this->withToken($token)->deleteJson("/api/{$app->api_namespace}/entities/{$entity->api_path}/{$record->uuid}")
        ->assertForbidden();
});

test('unauthenticated user cannot delete record', function () {
    $app = StudioApp::factory()->create();
    $entity = makeEnabledEntity($app, ['is_public' => true]);
    $record = DynamicRecord::factory()->for($app, 'studioApp')->for($entity, 'dynamicEntity')->published()->create();

    $this->deleteJson("/api/{$app->api_namespace}/entities/{$entity->api_path}/{$record->uuid}")
        ->assertUnauthorized();
});

test('unknown app returns 404', function () {
    $this->getJson('/api/nonexistent-app-xyz/entities')
        ->assertNotFound();
});
