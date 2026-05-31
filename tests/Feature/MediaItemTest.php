<?php

use App\Enums\MediaVisibility;
use App\Models\MediaCollection;
use App\Models\MediaItem;
use App\Models\StudioApp;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('media item can be created', function () {
    $app = StudioApp::factory()->create();

    $item = MediaItem::factory()->forApp($app)->create([
        'original_name' => 'photo.jpg',
        'file_name' => 'stored-uuid.jpg',
        'mime_type' => 'image/jpeg',
        'extension' => 'jpg',
        'size_bytes' => 204800,
    ]);

    expect($item)->toBeInstanceOf(MediaItem::class)
        ->and($item->original_name)->toBe('photo.jpg')
        ->and($item->mime_type)->toBe('image/jpeg')
        ->and($item->size_bytes)->toBe(204800);
});

test('media item belongs to studio app', function () {
    $app = StudioApp::factory()->create();
    $item = MediaItem::factory()->forApp($app)->create();

    expect($item->studioApp)->toBeInstanceOf(StudioApp::class)
        ->and($item->studioApp->id)->toBe($app->id);
});

test('media item belongs to media collection', function () {
    $app = StudioApp::factory()->create();
    $collection = MediaCollection::factory()->forApp($app)->create();
    $item = MediaItem::factory()->forApp($app)->create(['media_collection_id' => $collection->id]);

    expect($item->mediaCollection)->toBeInstanceOf(MediaCollection::class)
        ->and($item->mediaCollection->id)->toBe($collection->id);
});

test('media item collection is nullable', function () {
    $app = StudioApp::factory()->create();
    $item = MediaItem::factory()->forApp($app)->create(['media_collection_id' => null]);

    expect($item->mediaCollection)->toBeNull();
});

test('media item belongs to uploaded user', function () {
    $app = StudioApp::factory()->create();
    $user = User::factory()->create();
    $item = MediaItem::factory()->forApp($app)->create(['uploaded_by_user_id' => $user->id]);

    expect($item->uploadedBy)->toBeInstanceOf(User::class)
        ->and($item->uploadedBy->id)->toBe($user->id);
});

test('media item uploaded by user is nullable', function () {
    $app = StudioApp::factory()->create();
    $item = MediaItem::factory()->forApp($app)->create(['uploaded_by_user_id' => null]);

    expect($item->uploadedBy)->toBeNull();
});

test('metadata cast works', function () {
    $app = StudioApp::factory()->create();
    $item = MediaItem::factory()->forApp($app)->create([
        'metadata' => ['source' => 'upload', 'tags' => ['hero']],
    ]);

    $fresh = MediaItem::find($item->id);

    expect($fresh->metadata)->toBe(['source' => 'upload', 'tags' => ['hero']]);
});

test('archived_at cast works', function () {
    $app = StudioApp::factory()->create();
    $item = MediaItem::factory()->archived()->forApp($app)->create();

    expect($item->archived_at)->toBeInstanceOf(Carbon::class);
});

test('archive helper sets archived_at', function () {
    $app = StudioApp::factory()->create();
    $item = MediaItem::factory()->forApp($app)->create(['archived_at' => null]);

    expect($item->isArchived())->toBeFalse();

    $item->archive();

    expect($item->fresh()->isArchived())->toBeTrue()
        ->and($item->fresh()->archived_at)->not->toBeNull();
});

test('visibility helpers work', function () {
    $app = StudioApp::factory()->create();

    $public = MediaItem::factory()->public()->forApp($app)->create();
    $private = MediaItem::factory()->private()->forApp($app)->create();
    $internal = MediaItem::factory()->internal()->forApp($app)->create();

    expect($public->isPublic())->toBeTrue()
        ->and($public->isPrivate())->toBeFalse()
        ->and($public->isInternal())->toBeFalse()
        ->and($private->isPublic())->toBeFalse()
        ->and($private->isPrivate())->toBeTrue()
        ->and($internal->isPublic())->toBeFalse()
        ->and($internal->isInternal())->toBeTrue();
});

test('default visibility is private', function () {
    $app = StudioApp::factory()->create();
    $item = MediaItem::factory()->forApp($app)->create();

    expect($item->visibility)->toBe(MediaVisibility::Private);
});

test('visibility is cast to MediaVisibility enum', function () {
    $app = StudioApp::factory()->create();
    $item = MediaItem::factory()->forApp($app)->create(['visibility' => 'public']);

    expect($item->visibility)->toBe(MediaVisibility::Public);
});

test('studio app has many media items', function () {
    $app = StudioApp::factory()->create();
    MediaItem::factory()->forApp($app)->count(4)->create();

    expect($app->mediaItems)->toHaveCount(4);
});

test('user has many uploaded media items', function () {
    $app = StudioApp::factory()->create();
    $user = User::factory()->create();
    MediaItem::factory()->forApp($app)->count(2)->create(['uploaded_by_user_id' => $user->id]);

    expect($user->uploadedMediaItems)->toHaveCount(2);
});

test('uuid is automatically generated', function () {
    $app = StudioApp::factory()->create();
    $item = MediaItem::factory()->forApp($app)->create();

    expect($item->uuid)->toBeString()->toHaveLength(36);
});
