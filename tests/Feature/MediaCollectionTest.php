<?php

use App\Enums\MediaVisibility;
use App\Models\MediaCollection;
use App\Models\MediaItem;
use App\Models\StudioApp;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('media collection can be created', function () {
    $app = StudioApp::factory()->create();

    $collection = MediaCollection::factory()->forApp($app)->create([
        'name' => 'Profile Photos',
        'slug' => 'profile-photos',
    ]);

    expect($collection)->toBeInstanceOf(MediaCollection::class)
        ->and($collection->name)->toBe('Profile Photos')
        ->and($collection->slug)->toBe('profile-photos');
});

test('media collection belongs to studio app', function () {
    $app = StudioApp::factory()->create();
    $collection = MediaCollection::factory()->forApp($app)->create();

    expect($collection->studioApp)->toBeInstanceOf(StudioApp::class)
        ->and($collection->studioApp->id)->toBe($app->id);
});

test('duplicate slug blocked for same app', function () {
    $app = StudioApp::factory()->create();
    MediaCollection::factory()->forApp($app)->create(['slug' => 'my-collection']);

    expect(fn () => MediaCollection::factory()->forApp($app)->create(['slug' => 'my-collection']))
        ->toThrow(QueryException::class);
});

test('same slug allowed across different apps', function () {
    $appA = StudioApp::factory()->create();
    $appB = StudioApp::factory()->create();

    $collectionA = MediaCollection::factory()->forApp($appA)->create(['slug' => 'photos']);
    $collectionB = MediaCollection::factory()->forApp($appB)->create(['slug' => 'photos']);

    expect($collectionA->slug)->toBe('photos')
        ->and($collectionB->slug)->toBe('photos')
        ->and($collectionA->studio_app_id)->not->toBe($collectionB->studio_app_id);
});

test('metadata cast works', function () {
    $app = StudioApp::factory()->create();
    $collection = MediaCollection::factory()->forApp($app)->create([
        'metadata' => ['max_items' => 100, 'allowed_types' => ['image']],
    ]);

    $fresh = MediaCollection::find($collection->id);

    expect($fresh->metadata)->toBe(['max_items' => 100, 'allowed_types' => ['image']]);
});

test('visibility helpers work for public', function () {
    $app = StudioApp::factory()->create();
    $collection = MediaCollection::factory()->public()->forApp($app)->create();

    expect($collection->isPublic())->toBeTrue()
        ->and($collection->isPrivate())->toBeFalse()
        ->and($collection->isInternal())->toBeFalse();
});

test('visibility helpers work for private', function () {
    $app = StudioApp::factory()->create();
    $collection = MediaCollection::factory()->private()->forApp($app)->create();

    expect($collection->isPublic())->toBeFalse()
        ->and($collection->isPrivate())->toBeTrue()
        ->and($collection->isInternal())->toBeFalse();
});

test('visibility helpers work for internal', function () {
    $app = StudioApp::factory()->create();
    $collection = MediaCollection::factory()->internal()->forApp($app)->create();

    expect($collection->isPublic())->toBeFalse()
        ->and($collection->isPrivate())->toBeFalse()
        ->and($collection->isInternal())->toBeTrue();
});

test('isEnabled returns correct value', function () {
    $app = StudioApp::factory()->create();

    $enabled = MediaCollection::factory()->forApp($app)->create(['is_enabled' => true]);
    $disabled = MediaCollection::factory()->disabled()->forApp($app)->create();

    expect($enabled->isEnabled())->toBeTrue()
        ->and($disabled->isEnabled())->toBeFalse();
});

test('media collection has many media items', function () {
    $app = StudioApp::factory()->create();
    $collection = MediaCollection::factory()->forApp($app)->create();
    MediaItem::factory()->forApp($app)->count(3)->create(['media_collection_id' => $collection->id]);

    expect($collection->mediaItems)->toHaveCount(3);
});

test('studio app has many media collections', function () {
    $app = StudioApp::factory()->create();
    MediaCollection::factory()->forApp($app)->count(3)->create();

    expect($app->mediaCollections)->toHaveCount(3);
});

test('visibility is cast to MediaVisibility enum', function () {
    $app = StudioApp::factory()->create();
    $collection = MediaCollection::factory()->forApp($app)->create(['visibility' => 'public']);

    expect($collection->visibility)->toBe(MediaVisibility::Public);
});
