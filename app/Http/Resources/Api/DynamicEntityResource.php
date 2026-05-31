<?php

namespace App\Http\Resources\Api;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class DynamicEntityResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'slug' => $this->slug,
            'description' => $this->description,
            'api_path' => $this->api_path,
            'is_public' => $this->is_public,
            'allow_create' => $this->allow_create,
            'allow_read' => $this->allow_read,
            'allow_update' => $this->allow_update,
            'allow_delete' => $this->allow_delete,
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
