<?php

use App\Models\DynamicEntity;
use App\Models\StudioApp;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('dynamic entity can be created', function () {
    $app = StudioApp::factory()->create();
    $entity = DynamicEntity::factory()->for($app, 'studioApp')->create(['name' => 'Products', 'slug' => 'products', 'api_path' => 'products']);

    expect($entity)->toBeInstanceOf(DynamicEntity::class)
        ->and($entity->studio_app_id)->toBe($app->id);
});

test('dynamic entity belongs to studio app', function () {
    $app = StudioApp::factory()->create();
    $entity = DynamicEntity::factory()->for($app, 'studioApp')->create();

    expect($entity->studioApp->id)->toBe($app->id);
});

test('duplicate slug is blocked for same app', function () {
    $app = StudioApp::factory()->create();
    DynamicEntity::factory()->for($app, 'studioApp')->create(['slug' => 'products', 'api_path' => 'products']);

    expect(fn () => DynamicEntity::factory()->for($app, 'studioApp')->create(['slug' => 'products', 'api_path' => 'products-2']))
        ->toThrow(QueryException::class);
});

test('duplicate api_path is blocked for same app', function () {
    $app = StudioApp::factory()->create();
    DynamicEntity::factory()->for($app, 'studioApp')->create(['slug' => 'products', 'api_path' => 'products']);

    expect(fn () => DynamicEntity::factory()->for($app, 'studioApp')->create(['slug' => 'products-2', 'api_path' => 'products']))
        ->toThrow(QueryException::class);
});

test('same slug is allowed across different apps', function () {
    $app1 = StudioApp::factory()->create();
    $app2 = StudioApp::factory()->create();

    DynamicEntity::factory()->for($app1, 'studioApp')->create(['slug' => 'products', 'api_path' => 'products']);
    $entity2 = DynamicEntity::factory()->for($app2, 'studioApp')->create(['slug' => 'products', 'api_path' => 'products']);

    expect($entity2->exists)->toBeTrue();
});

test('metadata cast works', function () {
    $app = StudioApp::factory()->create();
    $entity = DynamicEntity::factory()->for($app, 'studioApp')->create(['metadata' => ['foo' => 'bar']]);

    expect($entity->fresh()->metadata)->toBeArray()
        ->and($entity->fresh()->metadata['foo'])->toBe('bar');
});

test('helper methods return correct values', function () {
    $app = StudioApp::factory()->create();

    $entity = DynamicEntity::factory()->for($app, 'studioApp')->create([
        'is_enabled' => true,
        'is_public' => true,
        'allow_create' => true,
        'allow_read' => true,
        'allow_update' => true,
        'allow_delete' => true,
    ]);

    expect($entity->isEnabled())->toBeTrue()
        ->and($entity->isPublic())->toBeTrue()
        ->and($entity->allowsCreate())->toBeTrue()
        ->and($entity->allowsRead())->toBeTrue()
        ->and($entity->allowsUpdate())->toBeTrue()
        ->and($entity->allowsDelete())->toBeTrue();
});

test('disabled helper returns false', function () {
    $app = StudioApp::factory()->create();
    $entity = DynamicEntity::factory()->for($app, 'studioApp')->disabled()->create();

    expect($entity->isEnabled())->toBeFalse();
});
