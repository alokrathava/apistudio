<?php

namespace App\Http\Controllers\Api;

use App\Http\Concerns\ApiResponds;
use App\Http\Controllers\Controller;
use App\Http\Resources\Api\MediaCollectionResource;
use App\Models\MediaCollection;
use App\Models\StudioApp;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class MediaCollectionController extends Controller
{
    use ApiResponds;

    public function index(Request $request): JsonResponse
    {
        /** @var StudioApp $studioApp */
        $studioApp = $request->attributes->get('studio_app');

        $collections = $studioApp->mediaCollections()
            ->where('is_enabled', true)
            ->latest()
            ->get();

        return $this->success(MediaCollectionResource::collection($collections));
    }

    public function show(Request $request, string $app, MediaCollection $mediaCollection): JsonResponse
    {
        /** @var StudioApp $studioApp */
        $studioApp = $request->attributes->get('studio_app');

        if ($mediaCollection->studio_app_id !== $studioApp->id) {
            return $this->notFound();
        }

        return $this->success(new MediaCollectionResource($mediaCollection));
    }
}
