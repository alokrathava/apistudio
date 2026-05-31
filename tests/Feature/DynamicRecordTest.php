<?php

use App\Enums\DynamicRecordStatus;
use App\Models\DynamicEntity;
use App\Models\DynamicRecord;
use App\Models\StudioApp;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('dynamic record can be created', function () {
    $app = StudioApp::factory()->create();
    $entity = DynamicEntity::factory()->for($app, 'studioApp')->create();
    $record = DynamicRecord::factory()
        ->for($app, 'studioApp')
        ->for($entity, 'dynamicEntity')
        ->create(['data' => ['title' => 'Hello']]);

    expect($record)->toBeInstanceOf(DynamicRecord::class)
        ->and($record->studio_app_id)->toBe($app->id);
});

test('dynamic record belongs to studio app', function () {
    $app = StudioApp::factory()->create();
    $entity = DynamicEntity::factory()->for($app, 'studioApp')->create();
    $record = DynamicRecord::factory()->for($app, 'studioApp')->for($entity, 'dynamicEntity')->create();

    expect($record->studioApp->id)->toBe($app->id);
});

test('dynamic record belongs to dynamic entity', function () {
    $app = StudioApp::factory()->create();
    $entity = DynamicEntity::factory()->for($app, 'studioApp')->create();
    $record = DynamicRecord::factory()->for($app, 'studioApp')->for($entity, 'dynamicEntity')->create();

    expect($record->dynamicEntity->id)->toBe($entity->id);
});

test('dynamic record belongs to created and updated users', function () {
    $app = StudioApp::factory()->create();
    $entity = DynamicEntity::factory()->for($app, 'studioApp')->create();
    $user = User::factory()->create();
    $record = DynamicRecord::factory()->for($app, 'studioApp')->for($entity, 'dynamicEntity')->create([
        'created_by_user_id' => $user->id,
        'updated_by_user_id' => $user->id,
    ]);

    expect($record->createdBy->id)->toBe($user->id)
        ->and($record->updatedBy->id)->toBe($user->id);
});

test('data and metadata casts work', function () {
    $app = StudioApp::factory()->create();
    $entity = DynamicEntity::factory()->for($app, 'studioApp')->create();
    $record = DynamicRecord::factory()->for($app, 'studioApp')->for($entity, 'dynamicEntity')->create([
        'data' => ['title' => 'Test', 'count' => 5],
        'metadata' => ['source' => 'api'],
    ]);

    expect($record->fresh()->data)->toBeArray()
        ->and($record->fresh()->data['title'])->toBe('Test')
        ->and($record->fresh()->metadata['source'])->toBe('api');
});

test('uuid is auto-generated', function () {
    $app = StudioApp::factory()->create();
    $entity = DynamicEntity::factory()->for($app, 'studioApp')->create();
    $record = DynamicRecord::factory()->for($app, 'studioApp')->for($entity, 'dynamicEntity')->create();

    expect($record->uuid)->not->toBeNull()
        ->and($record->uuid)->toMatch('/^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$/');
});

test('status helper methods work', function () {
    $app = StudioApp::factory()->create();
    $entity = DynamicEntity::factory()->for($app, 'studioApp')->create();

    $draft = DynamicRecord::factory()->for($app, 'studioApp')->for($entity, 'dynamicEntity')->draft()->create();
    $published = DynamicRecord::factory()->for($app, 'studioApp')->for($entity, 'dynamicEntity')->published()->create();
    $archived = DynamicRecord::factory()->for($app, 'studioApp')->for($entity, 'dynamicEntity')->archived()->create();

    expect($draft->isDraft())->toBeTrue()
        ->and($published->isPublished())->toBeTrue()
        ->and($archived->isArchived())->toBeTrue();
});

test('archive helper sets status and archived_at', function () {
    $app = StudioApp::factory()->create();
    $entity = DynamicEntity::factory()->for($app, 'studioApp')->create();
    $record = DynamicRecord::factory()->for($app, 'studioApp')->for($entity, 'dynamicEntity')->published()->create();

    $record->archive();

    expect($record->fresh()->status)->toBe(DynamicRecordStatus::Archived)
        ->and($record->fresh()->archived_at)->not->toBeNull();
});

test('publish helper sets status and published_at', function () {
    $app = StudioApp::factory()->create();
    $entity = DynamicEntity::factory()->for($app, 'studioApp')->create();
    $record = DynamicRecord::factory()->for($app, 'studioApp')->for($entity, 'dynamicEntity')->draft()->create();

    $record->publish();

    expect($record->fresh()->status)->toBe(DynamicRecordStatus::Published)
        ->and($record->fresh()->published_at)->not->toBeNull();
});
