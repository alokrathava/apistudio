<?php

namespace App\Http\Resources\Api;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class MediaItemResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'uuid' => $this->uuid,
            'original_name' => $this->original_name,
            'file_name' => $this->file_name,
            'mime_type' => $this->mime_type,
            'extension' => $this->extension,
            'size_bytes' => $this->size_bytes,
            'visibility' => $this->visibility->value,
            'title' => $this->title,
            'alt_text' => $this->alt_text,
            'description' => $this->description,
            'metadata' => $this->metadata,
            'collection' => $this->whenLoaded('mediaCollection', fn () => [
                'id' => $this->mediaCollection->id,
                'name' => $this->mediaCollection->name,
                'slug' => $this->mediaCollection->slug,
            ]),
            'is_archived' => $this->isArchived(),
            'archived_at' => $this->archived_at?->toIso8601String(),
            'public_url' => $this->isPublic() ? $this->publicUrl() : null,
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
