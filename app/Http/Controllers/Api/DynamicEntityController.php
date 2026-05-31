<?php

namespace App\Http\Controllers\Api;

use App\Enums\DynamicRecordStatus;
use App\Http\Concerns\ApiResponds;
use App\Http\Controllers\Controller;
use App\Http\Resources\Api\DynamicEntityResource;
use App\Http\Resources\Api\DynamicFieldResource;
use App\Http\Resources\Api\DynamicRecordResource;
use App\Models\DynamicEntity;
use App\Models\DynamicRecord;
use App\Models\StudioApp;
use App\Services\DynamicRecordValidator;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\Response;

class DynamicEntityController extends Controller
{
    use ApiResponds;

    public function __construct(private readonly DynamicRecordValidator $validator) {}

    /**
     * GET /api/{app}/entities
     * List enabled entities for the resolved app.
     */
    public function listEntities(Request $request): JsonResponse
    {
        /** @var StudioApp $studioApp */
        $studioApp = $request->attributes->get('studio_app');

        $isAuthenticated = auth('sanctum')->user() !== null;

        $query = DynamicEntity::where('studio_app_id', $studioApp->id)
            ->where('is_enabled', true);

        if (! $isAuthenticated) {
            $query->where('is_public', true);
        }

        $entities = $query->get();

        return $this->success(DynamicEntityResource::collection($entities));
    }

    /**
     * GET /api/{app}/entities/{entity}/schema
     * Return entity + field definitions.
     */
    public function schema(Request $request, string $app, string $entityPath): JsonResponse
    {
        /** @var StudioApp $studioApp */
        $studioApp = $request->attributes->get('studio_app');

        $entity = DynamicEntity::where('studio_app_id', $studioApp->id)
            ->where('api_path', $entityPath)
            ->where('is_enabled', true)
            ->first();

        if (! $entity) {
            return $this->notFound('Entity not found.');
        }

        if (! $entity->isPublic() && auth('sanctum')->user() === null) {
            return $this->unauthorized('Authentication required.');
        }

        $entity->load('dynamicFields');

        return $this->success([
            'entity' => new DynamicEntityResource($entity),
            'fields' => DynamicFieldResource::collection($entity->dynamicFields),
        ]);
    }

    /**
     * GET /api/{app}/entities/{entity}
     * List records for the entity.
     */
    public function index(Request $request, string $app, string $entityPath): JsonResponse
    {
        /** @var StudioApp $studioApp */
        $studioApp = $request->attributes->get('studio_app');

        $entity = $this->resolveEntity($studioApp, $entityPath);

        if (! $entity) {
            return $this->notFound('Entity not found.');
        }

        [$authorized, $errorResponse] = $this->authorizeRead($request, $entity);
        if (! $authorized) {
            return $errorResponse;
        }

        if (! $entity->allowsRead()) {
            return $this->forbidden('Read access is not enabled for this entity.');
        }

        $query = DynamicRecord::where('studio_app_id', $studioApp->id)
            ->where('dynamic_entity_id', $entity->id)
            ->where('status', '!=', DynamicRecordStatus::Archived->value);

        $entity->load('dynamicFields');

        // Simple search on searchable fields
        if ($request->filled('search')) {
            $search = $request->query('search');
            $searchableKeys = $entity->dynamicFields->filter->isSearchable()->pluck('key');
            if ($searchableKeys->isNotEmpty()) {
                $query->where(function ($q) use ($searchableKeys, $search): void {
                    foreach ($searchableKeys as $key) {
                        $q->orWhereJsonContains("data->{$key}", $search);
                    }
                });
            }
        }

        // Simple filters on filterable fields
        foreach ($entity->dynamicFields->filter->isFilterable() as $field) {
            if ($request->filled($field->key)) {
                $query->whereJsonContains("data->{$field->key}", $request->query($field->key));
            }
        }

        $records = $query->paginate(25);

        return $this->success(
            DynamicRecordResource::collection($records->items()),
            meta: [
                'current_page' => $records->currentPage(),
                'last_page' => $records->lastPage(),
                'per_page' => $records->perPage(),
                'total' => $records->total(),
            ],
        );
    }

    /**
     * POST /api/{app}/entities/{entity}
     * Create a new dynamic record.
     */
    public function store(Request $request, string $app, string $entityPath): JsonResponse
    {
        /** @var StudioApp $studioApp */
        $studioApp = $request->attributes->get('studio_app');

        $entity = $this->resolveEntity($studioApp, $entityPath);

        if (! $entity) {
            return $this->notFound('Entity not found.');
        }

        if (! $entity->allowsCreate()) {
            return $this->forbidden('Create access is not enabled for this entity.');
        }

        $entity->load('dynamicFields');

        try {
            $cleanData = $this->validator->validate(
                $request->only($entity->dynamicFields->pluck('key')->toArray()),
                $entity->dynamicFields,
                studioApp: $studioApp,
            );
        } catch (ValidationException $e) {
            return $this->validationFailed('Validation failed.', $e->errors());
        }

        // Uniqueness checks
        foreach ($entity->dynamicFields->filter->isUnique() as $field) {
            if (isset($cleanData[$field->key])) {
                if (! $this->validator->checkUniqueness($entity, $field, $cleanData[$field->key])) {
                    return $this->validationFailed('Validation failed.', [
                        $field->key => ["The {$field->label} must be unique."],
                    ]);
                }
            }
        }

        $record = DynamicRecord::create([
            'studio_app_id' => $studioApp->id,
            'dynamic_entity_id' => $entity->id,
            'created_by_user_id' => $request->user()->id,
            'updated_by_user_id' => $request->user()->id,
            'data' => $cleanData,
            'status' => DynamicRecordStatus::Published,
            'published_at' => now(),
        ]);

        $record->load('dynamicEntity');

        return $this->success(new DynamicRecordResource($record), status: Response::HTTP_CREATED);
    }

    /**
     * GET /api/{app}/entities/{entity}/{record}
     * Show a single dynamic record.
     */
    public function show(Request $request, string $app, string $entityPath, string $recordUuid): JsonResponse
    {
        /** @var StudioApp $studioApp */
        $studioApp = $request->attributes->get('studio_app');

        $entity = $this->resolveEntity($studioApp, $entityPath);

        if (! $entity) {
            return $this->notFound('Entity not found.');
        }

        [$authorized, $errorResponse] = $this->authorizeRead($request, $entity);
        if (! $authorized) {
            return $errorResponse;
        }

        if (! $entity->allowsRead()) {
            return $this->forbidden('Read access is not enabled for this entity.');
        }

        $record = DynamicRecord::where('studio_app_id', $studioApp->id)
            ->where('dynamic_entity_id', $entity->id)
            ->where('uuid', $recordUuid)
            ->where('status', '!=', DynamicRecordStatus::Archived->value)
            ->first();

        if (! $record) {
            return $this->notFound('Record not found.');
        }

        $record->load('dynamicEntity');

        return $this->success(new DynamicRecordResource($record));
    }

    /**
     * PATCH /api/{app}/entities/{entity}/{record}
     * Update a dynamic record.
     */
    public function update(Request $request, string $app, string $entityPath, string $recordUuid): JsonResponse
    {
        /** @var StudioApp $studioApp */
        $studioApp = $request->attributes->get('studio_app');

        $entity = $this->resolveEntity($studioApp, $entityPath);

        if (! $entity) {
            return $this->notFound('Entity not found.');
        }

        if (! $entity->allowsUpdate()) {
            return $this->forbidden('Update access is not enabled for this entity.');
        }

        $record = DynamicRecord::where('studio_app_id', $studioApp->id)
            ->where('dynamic_entity_id', $entity->id)
            ->where('uuid', $recordUuid)
            ->first();

        if (! $record) {
            return $this->notFound('Record not found.');
        }

        $entity->load('dynamicFields');

        $incomingKeys = array_intersect(
            array_keys($request->all()),
            $entity->dynamicFields->pluck('key')->toArray()
        );

        $partialPayload = array_merge($record->data ?? [], $request->only($incomingKeys));

        try {
            $cleanData = $this->validator->validate($partialPayload, $entity->dynamicFields, $record, $studioApp);
        } catch (ValidationException $e) {
            return $this->validationFailed('Validation failed.', $e->errors());
        }

        // Uniqueness checks excluding current record
        foreach ($entity->dynamicFields->filter->isUnique() as $field) {
            if (isset($cleanData[$field->key])) {
                if (! $this->validator->checkUniqueness($entity, $field, $cleanData[$field->key], $record->id)) {
                    return $this->validationFailed('Validation failed.', [
                        $field->key => ["The {$field->label} must be unique."],
                    ]);
                }
            }
        }

        $record->update([
            'data' => $cleanData,
            'updated_by_user_id' => $request->user()->id,
        ]);

        $record->load('dynamicEntity');

        return $this->success(new DynamicRecordResource($record));
    }

    /**
     * DELETE /api/{app}/entities/{entity}/{record}
     * Archive (soft-delete via status) a dynamic record.
     */
    public function destroy(Request $request, string $app, string $entityPath, string $recordUuid): JsonResponse
    {
        /** @var StudioApp $studioApp */
        $studioApp = $request->attributes->get('studio_app');

        $entity = $this->resolveEntity($studioApp, $entityPath);

        if (! $entity) {
            return $this->notFound('Entity not found.');
        }

        if (! $entity->allowsDelete()) {
            return $this->forbidden('Delete access is not enabled for this entity.');
        }

        $record = DynamicRecord::where('studio_app_id', $studioApp->id)
            ->where('dynamic_entity_id', $entity->id)
            ->where('uuid', $recordUuid)
            ->first();

        if (! $record) {
            return $this->notFound('Record not found.');
        }

        $record->archive();

        return $this->success(message: 'Record archived successfully.');
    }

    private function resolveEntity(StudioApp $studioApp, string $apiPath): ?DynamicEntity
    {
        return DynamicEntity::where('studio_app_id', $studioApp->id)
            ->where('api_path', $apiPath)
            ->where('is_enabled', true)
            ->first();
    }

    /**
     * @return array{bool, JsonResponse|null}
     */
    private function authorizeRead(Request $request, DynamicEntity $entity): array
    {
        if ($entity->isPublic()) {
            return [true, null];
        }

        if (auth('sanctum')->user() === null) {
            return [false, $this->unauthorized('Authentication required.')];
        }

        return [true, null];
    }
}
