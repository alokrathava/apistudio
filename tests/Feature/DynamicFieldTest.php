<?php

use App\Enums\DynamicFieldType;
use App\Models\DynamicEntity;
use App\Models\DynamicField;
use App\Models\StudioApp;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('dynamic field can be created', function () {
    $app = StudioApp::factory()->create();
    $entity = DynamicEntity::factory()->for($app, 'studioApp')->create();
    $field = DynamicField::factory()->for($entity, 'dynamicEntity')->create(['key' => 'title', 'type' => 'string']);

    expect($field)->toBeInstanceOf(DynamicField::class)
        ->and($field->dynamic_entity_id)->toBe($entity->id);
});

test('dynamic field belongs to dynamic entity', function () {
    $app = StudioApp::factory()->create();
    $entity = DynamicEntity::factory()->for($app, 'studioApp')->create();
    $field = DynamicField::factory()->for($entity, 'dynamicEntity')->create();

    expect($field->dynamicEntity->id)->toBe($entity->id);
});

test('duplicate key is blocked for same entity', function () {
    $app = StudioApp::factory()->create();
    $entity = DynamicEntity::factory()->for($app, 'studioApp')->create();
    DynamicField::factory()->for($entity, 'dynamicEntity')->create(['key' => 'title']);

    expect(fn () => DynamicField::factory()->for($entity, 'dynamicEntity')->create(['key' => 'title']))
        ->toThrow(QueryException::class);
});

test('same key is allowed across different entities', function () {
    $app = StudioApp::factory()->create();
    $entity1 = DynamicEntity::factory()->for($app, 'studioApp')->create(['slug' => 'e1', 'api_path' => 'e1']);
    $entity2 = DynamicEntity::factory()->for($app, 'studioApp')->create(['slug' => 'e2', 'api_path' => 'e2']);

    DynamicField::factory()->for($entity1, 'dynamicEntity')->create(['key' => 'title']);
    $field2 = DynamicField::factory()->for($entity2, 'dynamicEntity')->create(['key' => 'title']);

    expect($field2->exists)->toBeTrue();
});

test('type is cast to DynamicFieldType enum', function () {
    $app = StudioApp::factory()->create();
    $entity = DynamicEntity::factory()->for($app, 'studioApp')->create();
    $field = DynamicField::factory()->for($entity, 'dynamicEntity')->create(['type' => 'email']);

    expect($field->fresh()->type)->toBe(DynamicFieldType::Email);
});

test('validation_rules, options, default_value casts work', function () {
    $app = StudioApp::factory()->create();
    $entity = DynamicEntity::factory()->for($app, 'studioApp')->create();
    $field = DynamicField::factory()->for($entity, 'dynamicEntity')->create([
        'validation_rules' => ['max' => 100],
        'options' => ['red', 'blue'],
        'default_value' => ['value' => 'hello'],
    ]);

    expect($field->fresh()->validation_rules)->toBeArray()
        ->and($field->fresh()->options)->toContain('red')
        ->and($field->fresh()->default_value['value'])->toBe('hello');
});

test('helper methods work', function () {
    $app = StudioApp::factory()->create();
    $entity = DynamicEntity::factory()->for($app, 'studioApp')->create();
    $field = DynamicField::factory()->for($entity, 'dynamicEntity')->create([
        'is_required' => true,
        'is_unique' => true,
        'is_searchable' => true,
        'is_filterable' => true,
    ]);

    expect($field->isRequired())->toBeTrue()
        ->and($field->isUnique())->toBeTrue()
        ->and($field->isSearchable())->toBeTrue()
        ->and($field->isFilterable())->toBeTrue();
});
