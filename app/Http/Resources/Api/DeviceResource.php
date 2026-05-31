<?php

namespace App\Http\Resources\Api;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class DeviceResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'uuid' => $this->uuid,
            'external_id' => $this->external_id,
            'name' => $this->name,
            'platform' => $this->platform,
            'os_version' => $this->os_version,
            'app_version' => $this->app_version,
            'model' => $this->model,
            'manufacturer' => $this->manufacturer,
            'status' => $this->status->value,
            'trust_level' => $this->trust_level->value,
            'device_type' => $this->whenLoaded('deviceType', fn () => $this->deviceType
                ? ['id' => $this->deviceType->id, 'key' => $this->deviceType->key, 'name' => $this->deviceType->name]
                : null),
            'metadata' => $this->metadata,
            'capabilities' => $this->capabilities,
            'last_seen_at' => $this->last_seen_at?->toIso8601String(),
            'registered_at' => $this->registered_at?->toIso8601String(),
            'revoked_at' => $this->revoked_at?->toIso8601String(),
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
