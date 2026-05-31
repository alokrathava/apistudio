<?php

namespace App\Http\Resources\Api;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class DeviceCheckInResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'device_uuid' => $this->whenLoaded('device', fn () => $this->device->uuid),
            'status' => $this->status,
            'battery_level' => $this->battery_level,
            'charging_status' => $this->charging_status,
            'network_type' => $this->network_type,
            'app_version' => $this->app_version,
            'os_version' => $this->os_version,
            'checked_in_at' => $this->checked_in_at?->toIso8601String(),
        ];
    }
}
