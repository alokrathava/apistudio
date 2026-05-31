<?php

namespace App\Http\Controllers\Api;

use App\Enums\AppUserMembershipStatus;
use App\Enums\MediaVisibility;
use App\Http\Concerns\ApiResponds;
use App\Http\Controllers\Controller;
use App\Http\Resources\Api\MediaItemResource;
use App\Models\AppUserMembership;
use App\Models\MediaCollection;
use App\Models\MediaItem;
use App\Models\StudioApp;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class MediaController extends Controller
{
    use ApiResponds;

    private const MAX_FILE_SIZE_KB = 10240; // 10 MB

    private const ALLOWED_MIME_TYPES = [
        'image/jpeg',
        'image/png',
        'image/webp',
        'image/gif',
        'application/pdf',
        'text/plain',
    ];

    public function index(Request $request): JsonResponse
    {
        /** @var StudioApp $studioApp */
        $studioApp = $request->attributes->get('studio_app');

        $query = $studioApp->mediaItems()
            ->with('mediaCollection');

        if ($request->boolean('archived')) {
            $query->whereNotNull('archived_at');
        } else {
            $query->whereNull('archived_at');
        }

        if ($request->filled('collection')) {
            $query->whereHas('mediaCollection', fn ($q) => $q->where('slug', $request->input('collection')));
        }

        if ($request->filled('visibility')) {
            $query->where('visibility', $request->input('visibility'));
        }

        if ($request->filled('mime_type')) {
            $query->where('mime_type', 'like', $request->input('mime_type').'%');
        }

        $paginated = $query->latest()->paginate(50);

        return $this->success(
            MediaItemResource::collection($paginated->items()),
            meta: [
                'current_page' => $paginated->currentPage(),
                'last_page' => $paginated->lastPage(),
                'per_page' => $paginated->perPage(),
                'total' => $paginated->total(),
            ],
        );
    }

    public function store(Request $request): JsonResponse
    {
        /** @var StudioApp $studioApp */
        $studioApp = $request->attributes->get('studio_app');

        $validated = $request->validate([
            'file' => [
                'required',
                'file',
                'max:'.self::MAX_FILE_SIZE_KB,
                'mimetypes:'.implode(',', self::ALLOWED_MIME_TYPES),
            ],
            'collection_id' => ['nullable', 'integer', 'exists:media_collections,id'],
            'collection_slug' => ['nullable', 'string'],
            'visibility' => ['nullable', 'string', 'in:public,private,internal'],
            'title' => ['nullable', 'string', 'max:255'],
            'alt_text' => ['nullable', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'metadata' => ['nullable', 'array'],
        ]);

        $collectionId = null;
        $collection = null;

        if (! empty($validated['collection_id'])) {
            $collection = MediaCollection::where('id', $validated['collection_id'])
                ->where('studio_app_id', $studioApp->id)
                ->first();

            if (! $collection) {
                return $this->notFound('Collection not found.');
            }

            $collectionId = $collection->id;
        } elseif (! empty($validated['collection_slug'])) {
            $collection = MediaCollection::where('slug', $validated['collection_slug'])
                ->where('studio_app_id', $studioApp->id)
                ->first();

            if (! $collection) {
                return $this->notFound('Collection not found.');
            }

            $collectionId = $collection->id;
        }

        $file = $request->file('file');
        $uuid = (string) Str::uuid();
        $extension = $file->getClientOriginalExtension();
        $fileName = $uuid.'.'.$extension;
        $collectionSlug = $collection ? $collection->slug : 'uncategorized';
        $path = "media/{$studioApp->id}/{$collectionSlug}/{$uuid}/{$fileName}";

        Storage::disk('public')->put($path, file_get_contents($file->getRealPath()));

        $mediaItem = MediaItem::create([
            'studio_app_id' => $studioApp->id,
            'media_collection_id' => $collectionId,
            'uploaded_by_user_id' => $request->user()?->id,
            'original_name' => $file->getClientOriginalName(),
            'file_name' => $fileName,
            'disk' => 'public',
            'path' => $path,
            'mime_type' => $file->getMimeType(),
            'extension' => $extension ?: null,
            'size_bytes' => $file->getSize(),
            'visibility' => MediaVisibility::from($validated['visibility'] ?? 'private'),
            'title' => $validated['title'] ?? null,
            'alt_text' => $validated['alt_text'] ?? null,
            'description' => $validated['description'] ?? null,
            'metadata' => $validated['metadata'] ?? null,
        ]);

        $mediaItem->load('mediaCollection');

        return $this->success(new MediaItemResource($mediaItem), status: Response::HTTP_CREATED);
    }

    public function show(Request $request, string $app, MediaItem $media): JsonResponse
    {
        /** @var StudioApp $studioApp */
        $studioApp = $request->attributes->get('studio_app');

        if ($media->studio_app_id !== $studioApp->id) {
            return $this->notFound();
        }

        if ($media->isArchived()) {
            return $this->notFound();
        }

        if (! $media->isPublic()) {
            $user = auth('sanctum')->user();

            if (! $user) {
                return $this->unauthorized();
            }

            if (! $this->userHasActiveMembership($user, $studioApp)) {
                return $this->forbidden('You do not have access to this app.');
            }
        }

        $media->load('mediaCollection');

        return $this->success(new MediaItemResource($media));
    }

    public function update(Request $request, string $app, MediaItem $media): JsonResponse
    {
        /** @var StudioApp $studioApp */
        $studioApp = $request->attributes->get('studio_app');

        if ($media->studio_app_id !== $studioApp->id) {
            return $this->notFound();
        }

        $validated = $request->validate([
            'title' => ['nullable', 'string', 'max:255'],
            'alt_text' => ['nullable', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'visibility' => ['nullable', 'string', 'in:public,private,internal'],
            'metadata' => ['nullable', 'array'],
            'media_collection_id' => ['nullable', 'integer'],
        ]);

        if (isset($validated['media_collection_id'])) {
            if ($validated['media_collection_id'] !== null) {
                $collection = MediaCollection::where('id', $validated['media_collection_id'])
                    ->where('studio_app_id', $studioApp->id)
                    ->first();

                if (! $collection) {
                    return $this->notFound('Collection not found.');
                }
            }
        }

        if (isset($validated['visibility'])) {
            $validated['visibility'] = MediaVisibility::from($validated['visibility']);
        }

        $media->update($validated);
        $media->load('mediaCollection');

        return $this->success(new MediaItemResource($media));
    }

    public function destroy(Request $request, string $app, MediaItem $media): JsonResponse
    {
        /** @var StudioApp $studioApp */
        $studioApp = $request->attributes->get('studio_app');

        if ($media->studio_app_id !== $studioApp->id) {
            return $this->notFound();
        }

        $media->archive();

        return $this->success(message: 'Media archived successfully.');
    }

    public function download(Request $request, string $app, MediaItem $media): StreamedResponse|JsonResponse
    {
        /** @var StudioApp $studioApp */
        $studioApp = $request->attributes->get('studio_app');

        if ($media->studio_app_id !== $studioApp->id) {
            return $this->notFound();
        }

        if ($media->isArchived()) {
            return $this->notFound();
        }

        if (! $media->isPublic()) {
            $user = auth('sanctum')->user();

            if (! $user) {
                return $this->unauthorized();
            }

            if (! $this->userHasActiveMembership($user, $studioApp)) {
                return $this->forbidden('You do not have access to this app.');
            }
        }

        $disk = Storage::disk($media->disk);

        if (! $disk->exists($media->path)) {
            return $this->notFound('File not found.');
        }

        return $disk->download($media->path, $media->original_name);
    }

    private function userHasActiveMembership(Authenticatable $user, StudioApp $studioApp): bool
    {
        return AppUserMembership::where('studio_app_id', $studioApp->id)
            ->where('user_id', $user->id)
            ->where('status', AppUserMembershipStatus::Active)
            ->exists();
    }
}
