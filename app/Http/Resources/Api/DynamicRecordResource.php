<?php

namespace App\Http\Resources\Api;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class DynamicRecordResource extends JsonResource
{
    // The 'data' key in toArray() conflicts with the default $wrap = 'data',
    // causing Laravel to skip the wrapper. We disable it explicitly so behaviour
    // is intentional and the response shape is always unwrapped.
    public static $wrap = null;

    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'uuid' => $this->uuid,
            'entity' => $this->whenLoaded('dynamicEntity', fn () => [
                'id' => $this->dynamicEntity->id,
                'slug' => $this->dynamicEntity->slug,
                'api_path' => $this->dynamicEntity->api_path,
            ]),
            'data' => $this->data,
            'status' => $this->status->value,
            'published_at' => $this->published_at?->toIso8601String(),
            'archived_at' => $this->archived_at?->toIso8601String(),
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
