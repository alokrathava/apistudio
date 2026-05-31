<?php

use App\Models\ApiRequestLog;
use App\Models\AppUserMembership;
use App\Models\MediaItem;
use App\Models\StudioApp;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

// Helper to create an authenticated app member
function createAppMember(StudioApp $app): array
{
    $user = User::factory()->create();
    AppUserMembership::factory()->for($app, 'studioApp')->for($user)->create();
    $token = $user->createToken($app->api_namespace)->plainTextToken;

    return [$user, $token];
}

// Upload

test('authenticated active app member can upload media', function () {
    Storage::fake('public');
    $app = StudioApp::factory()->create();
    [, $token] = createAppMember($app);

    $file = UploadedFile::fake()->create('photo.jpg', 100, 'image/jpeg');

    $response = $this->withToken($token)->postJson("/api/{$app->api_namespace}/media", [
        'file' => $file,
    ]);

    $response->assertCreated()
        ->assertJsonStructure(['data' => ['uuid', 'original_name', 'mime_type', 'visibility']]);
});

test('uploaded media belongs to resolved app', function () {
    Storage::fake('public');
    $app = StudioApp::factory()->create();
    [, $token] = createAppMember($app);

    $file = UploadedFile::fake()->create('photo.jpg', 100, 'image/jpeg');

    $this->withToken($token)->postJson("/api/{$app->api_namespace}/media", ['file' => $file]);

    $item = MediaItem::first();
    expect($item->studio_app_id)->toBe($app->id);
});

test('file stored under app specific path', function () {
    Storage::fake('public');
    $app = StudioApp::factory()->create();
    [, $token] = createAppMember($app);

    $file = UploadedFile::fake()->create('photo.jpg', 100, 'image/jpeg');

    $this->withToken($token)->postJson("/api/{$app->api_namespace}/media", ['file' => $file]);

    $item = MediaItem::first();
    expect($item->path)->toContain("media/{$app->id}/");
    Storage::disk('public')->assertExists($item->path);
});

test('media defaults to private visibility', function () {
    Storage::fake('public');
    $app = StudioApp::factory()->create();
    [, $token] = createAppMember($app);

    $file = UploadedFile::fake()->create('photo.jpg', 100, 'image/jpeg');

    $this->withToken($token)->postJson("/api/{$app->api_namespace}/media", ['file' => $file]);

    expect(MediaItem::first()->visibility->value)->toBe('private');
});

test('unauthenticated user cannot upload media', function () {
    $app = StudioApp::factory()->create();

    $file = UploadedFile::fake()->create('photo.jpg', 100, 'image/jpeg');

    $this->postJson("/api/{$app->api_namespace}/media", ['file' => $file])
        ->assertUnauthorized();
});

test('invalid file type is rejected', function () {
    Storage::fake('public');
    $app = StudioApp::factory()->create();
    [, $token] = createAppMember($app);

    $file = UploadedFile::fake()->create('script.exe', 100, 'application/octet-stream');

    $this->withToken($token)->postJson("/api/{$app->api_namespace}/media", ['file' => $file])
        ->assertUnprocessable();
});

test('oversized file is rejected', function () {
    Storage::fake('public');
    $app = StudioApp::factory()->create();
    [, $token] = createAppMember($app);

    $file = UploadedFile::fake()->create('big.jpg', 11000, 'image/jpeg');

    $this->withToken($token)->postJson("/api/{$app->api_namespace}/media", ['file' => $file])
        ->assertUnprocessable();
});

// Listing

test('user can list media for their app', function () {
    Storage::fake('public');
    $app = StudioApp::factory()->create();
    [$user, $token] = createAppMember($app);
    MediaItem::factory()->forApp($app)->count(3)->create(['archived_at' => null]);

    $response = $this->withToken($token)->getJson("/api/{$app->api_namespace}/media");

    $response->assertOk()
        ->assertJsonCount(3, 'data');
});

test('user cannot list another app media', function () {
    $app = StudioApp::factory()->create();
    $otherApp = StudioApp::factory()->create();
    [, $token] = createAppMember($app);
    MediaItem::factory()->forApp($otherApp)->count(3)->create();

    $response = $this->withToken($token)->getJson("/api/{$app->api_namespace}/media");

    $response->assertOk()
        ->assertJsonCount(0, 'data');
});

test('archived media excluded from normal listing', function () {
    $app = StudioApp::factory()->create();
    [, $token] = createAppMember($app);
    MediaItem::factory()->forApp($app)->count(2)->create(['archived_at' => null]);
    MediaItem::factory()->archived()->forApp($app)->count(1)->create();

    $response = $this->withToken($token)->getJson("/api/{$app->api_namespace}/media");

    $response->assertOk()
        ->assertJsonCount(2, 'data');
});

test('listing with archived=true returns archived media', function () {
    $app = StudioApp::factory()->create();
    [, $token] = createAppMember($app);
    MediaItem::factory()->archived()->forApp($app)->count(2)->create();

    $response = $this->withToken($token)->getJson("/api/{$app->api_namespace}/media?archived=1");

    $response->assertOk()
        ->assertJsonCount(2, 'data');
});

// Show

test('private media can be viewed by app member', function () {
    $app = StudioApp::factory()->create();
    [, $token] = createAppMember($app);
    $item = MediaItem::factory()->private()->forApp($app)->create();

    $this->withToken($token)->getJson("/api/{$app->api_namespace}/media/{$item->id}")
        ->assertOk()
        ->assertJsonPath('data.uuid', $item->uuid);
});

test('private media cannot be viewed without auth', function () {
    $app = StudioApp::factory()->create();
    $item = MediaItem::factory()->private()->forApp($app)->create();

    $this->getJson("/api/{$app->api_namespace}/media/{$item->id}")
        ->assertUnauthorized();
});

test('internal media cannot be viewed without auth', function () {
    $app = StudioApp::factory()->create();
    $item = MediaItem::factory()->internal()->forApp($app)->create();

    $this->getJson("/api/{$app->api_namespace}/media/{$item->id}")
        ->assertUnauthorized();
});

test('public media can be viewed without auth', function () {
    $app = StudioApp::factory()->create();
    $item = MediaItem::factory()->public()->forApp($app)->create();

    $this->getJson("/api/{$app->api_namespace}/media/{$item->id}")
        ->assertOk()
        ->assertJsonPath('data.uuid', $item->uuid);
});

test('user cannot view another app private media', function () {
    $app = StudioApp::factory()->create();
    $otherApp = StudioApp::factory()->create();
    [, $token] = createAppMember($app);
    $item = MediaItem::factory()->private()->forApp($otherApp)->create();

    $this->withToken($token)->getJson("/api/{$app->api_namespace}/media/{$item->id}")
        ->assertNotFound();
});

test('archived media cannot be viewed', function () {
    $app = StudioApp::factory()->create();
    [, $token] = createAppMember($app);
    $item = MediaItem::factory()->archived()->forApp($app)->create();

    $this->withToken($token)->getJson("/api/{$app->api_namespace}/media/{$item->id}")
        ->assertNotFound();
});

// Update

test('app member can update media metadata', function () {
    $app = StudioApp::factory()->create();
    [, $token] = createAppMember($app);
    $item = MediaItem::factory()->private()->forApp($app)->create(['title' => null]);

    $response = $this->withToken($token)->patchJson("/api/{$app->api_namespace}/media/{$item->id}", [
        'title' => 'Updated Title',
        'visibility' => 'public',
    ]);

    $response->assertOk();
    expect($item->fresh()->title)->toBe('Updated Title')
        ->and($item->fresh()->visibility->value)->toBe('public');
});

test('user cannot update another app media', function () {
    $app = StudioApp::factory()->create();
    $otherApp = StudioApp::factory()->create();
    [, $token] = createAppMember($app);
    $item = MediaItem::factory()->forApp($otherApp)->create();

    $this->withToken($token)->patchJson("/api/{$app->api_namespace}/media/{$item->id}", [
        'title' => 'Hack',
    ])->assertNotFound();
});

test('studio_app_id cannot be changed via update', function () {
    $app = StudioApp::factory()->create();
    $otherApp = StudioApp::factory()->create();
    [, $token] = createAppMember($app);
    $item = MediaItem::factory()->forApp($app)->create();

    $this->withToken($token)->patchJson("/api/{$app->api_namespace}/media/{$item->id}", [
        'studio_app_id' => $otherApp->id,
    ])->assertOk();

    expect($item->fresh()->studio_app_id)->toBe($app->id);
});

// Archive / Delete

test('delete archives media item by setting archived_at', function () {
    $app = StudioApp::factory()->create();
    [, $token] = createAppMember($app);
    $item = MediaItem::factory()->forApp($app)->create(['archived_at' => null]);

    $this->withToken($token)->deleteJson("/api/{$app->api_namespace}/media/{$item->id}")
        ->assertOk();

    expect($item->fresh()->isArchived())->toBeTrue();
});

test('user cannot delete another app media', function () {
    $app = StudioApp::factory()->create();
    $otherApp = StudioApp::factory()->create();
    [, $token] = createAppMember($app);
    $item = MediaItem::factory()->forApp($otherApp)->create();

    $this->withToken($token)->deleteJson("/api/{$app->api_namespace}/media/{$item->id}")
        ->assertNotFound();
});

// Download

test('public media can be downloaded without auth', function () {
    Storage::fake('public');
    $app = StudioApp::factory()->create();
    $item = MediaItem::factory()->public()->forApp($app)->create([
        'path' => 'media/test/photo.jpg',
        'disk' => 'public',
        'original_name' => 'photo.jpg',
    ]);
    Storage::disk('public')->put('media/test/photo.jpg', 'fake content');

    $this->get("/api/{$app->api_namespace}/media/{$item->id}/download")
        ->assertOk();
});

test('private media cannot be downloaded without auth', function () {
    $app = StudioApp::factory()->create();
    $item = MediaItem::factory()->private()->forApp($app)->create();

    $this->getJson("/api/{$app->api_namespace}/media/{$item->id}/download")
        ->assertUnauthorized();
});

test('internal media cannot be downloaded without auth', function () {
    $app = StudioApp::factory()->create();
    $item = MediaItem::factory()->internal()->forApp($app)->create();

    $this->getJson("/api/{$app->api_namespace}/media/{$item->id}/download")
        ->assertUnauthorized();
});

test('archived media cannot be downloaded publicly', function () {
    $app = StudioApp::factory()->create();
    $item = MediaItem::factory()->public()->archived()->forApp($app)->create();

    $this->getJson("/api/{$app->api_namespace}/media/{$item->id}/download")
        ->assertNotFound();
});

test('user cannot download another app private media', function () {
    $app = StudioApp::factory()->create();
    $otherApp = StudioApp::factory()->create();
    [, $token] = createAppMember($app);
    $item = MediaItem::factory()->private()->forApp($otherApp)->create();

    $this->withToken($token)->getJson("/api/{$app->api_namespace}/media/{$item->id}/download")
        ->assertNotFound();
});

// Logging interaction

test('media upload request does not store file content in logs', function () {
    Storage::fake('public');
    $app = StudioApp::factory()->create();
    [, $token] = createAppMember($app);
    $file = UploadedFile::fake()->create('photo.jpg', 100, 'image/jpeg');

    $this->withToken($token)->postJson("/api/{$app->api_namespace}/media", ['file' => $file]);

    $log = ApiRequestLog::first();
    expect($log->request_payload)->toBe(['has_files' => true]);
});
