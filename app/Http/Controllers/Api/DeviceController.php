<?php

namespace App\Http\Controllers\Api;

use App\Enums\DeviceStatus;
use App\Enums\DeviceTrustLevel;
use App\Http\Concerns\ApiResponds;
use App\Http\Controllers\Controller;
use App\Http\Resources\Api\DeviceCheckInResource;
use App\Http\Resources\Api\DeviceResource;
use App\Models\Device;
use App\Models\DeviceCheckIn;
use App\Models\DeviceType;
use App\Models\StudioApp;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class DeviceController extends Controller
{
    use ApiResponds;

    public function register(Request $request): JsonResponse
    {
        /** @var StudioApp $studioApp */
        $studioApp = $request->attributes->get('studio_app');

        $validated = $request->validate([
            'device_type_key' => ['nullable', 'string', 'max:100'],
            'device_type_id' => ['nullable', 'integer'],
            'external_id' => ['nullable', 'string', 'max:255'],
            'name' => ['nullable', 'string', 'max:255'],
            'platform' => ['nullable', 'string', 'max:100'],
            'os_version' => ['nullable', 'string', 'max:100'],
            'app_version' => ['nullable', 'string', 'max:100'],
            'model' => ['nullable', 'string', 'max:255'],
            'manufacturer' => ['nullable', 'string', 'max:255'],
            'metadata' => ['nullable', 'array'],
            'capabilities' => ['nullable', 'array'],
        ]);

        $deviceTypeId = null;

        if (! empty($validated['device_type_id'])) {
            $deviceType = DeviceType::where('id', $validated['device_type_id'])
                ->where('studio_app_id', $studioApp->id)
                ->where('is_enabled', true)
                ->first();

            if (! $deviceType) {
                return $this->notFound('Device type not found.');
            }

            $deviceTypeId = $deviceType->id;
        } elseif (! empty($validated['device_type_key'])) {
            $deviceType = DeviceType::where('key', $validated['device_type_key'])
                ->where('studio_app_id', $studioApp->id)
                ->where('is_enabled', true)
                ->first();

            if (! $deviceType) {
                return $this->notFound('Device type not found.');
            }

            $deviceTypeId = $deviceType->id;
        }

        $externalId = $validated['external_id'] ?? null;

        $device = null;

        if ($externalId !== null) {
            $device = Device::where('studio_app_id', $studioApp->id)
                ->where('external_id', $externalId)
                ->withTrashed()
                ->first();
        }

        if ($device) {
            $device->restore();
            $device->update(array_filter([
                'device_type_id' => $deviceTypeId,
                'registered_by_user_id' => $request->user()->id,
                'name' => $validated['name'] ?? $device->name,
                'platform' => $validated['platform'] ?? $device->platform,
                'os_version' => $validated['os_version'] ?? $device->os_version,
                'app_version' => $validated['app_version'] ?? $device->app_version,
                'model' => $validated['model'] ?? $device->model,
                'manufacturer' => $validated['manufacturer'] ?? $device->manufacturer,
                'status' => DeviceStatus::Active->value,
                'metadata' => $validated['metadata'] ?? $device->metadata,
                'capabilities' => $validated['capabilities'] ?? $device->capabilities,
            ], fn ($v) => $v !== null));
        } else {
            $device = Device::create([
                'studio_app_id' => $studioApp->id,
                'device_type_id' => $deviceTypeId,
                'registered_by_user_id' => $request->user()->id,
                'external_id' => $externalId,
                'name' => $validated['name'] ?? null,
                'platform' => $validated['platform'] ?? null,
                'os_version' => $validated['os_version'] ?? null,
                'app_version' => $validated['app_version'] ?? null,
                'model' => $validated['model'] ?? null,
                'manufacturer' => $validated['manufacturer'] ?? null,
                'status' => DeviceStatus::Active,
                'trust_level' => DeviceTrustLevel::Unknown,
                'metadata' => $validated['metadata'] ?? null,
                'capabilities' => $validated['capabilities'] ?? null,
                'registered_at' => now(),
            ]);
        }

        $device->load('deviceType');

        return $this->success(new DeviceResource($device), status: Response::HTTP_CREATED);
    }

    public function checkIn(Request $request): JsonResponse
    {
        /** @var StudioApp $studioApp */
        $studioApp = $request->attributes->get('studio_app');

        $validated = $request->validate([
            'uuid' => ['nullable', 'string', 'uuid'],
            'external_id' => ['nullable', 'string', 'max:255'],
            'status' => ['nullable', 'string', 'max:100'],
            'battery_level' => ['nullable', 'integer', 'min:0', 'max:100'],
            'charging_status' => ['nullable', 'string', 'max:100'],
            'network_type' => ['nullable', 'string', 'max:100'],
            'app_version' => ['nullable', 'string', 'max:100'],
            'os_version' => ['nullable', 'string', 'max:100'],
            'health' => ['nullable', 'array'],
            'telemetry' => ['nullable', 'array'],
            'metadata' => ['nullable', 'array'],
            'capabilities' => ['nullable', 'array'],
        ]);

        $device = $this->resolveDevice($studioApp, $validated['uuid'] ?? null, $validated['external_id'] ?? null);

        if (! $device) {
            return $this->notFound('Device not found.');
        }

        if ($device->isRevoked() || $device->isSuspended()) {
            return $this->forbidden('Device is not permitted to check in.');
        }

        $ipAddress = $request->ip();

        $checkIn = DeviceCheckIn::create([
            'studio_app_id' => $studioApp->id,
            'device_id' => $device->id,
            'user_id' => $request->user()?->id,
            'status' => $validated['status'] ?? null,
            'battery_level' => $validated['battery_level'] ?? null,
            'charging_status' => $validated['charging_status'] ?? null,
            'network_type' => $validated['network_type'] ?? null,
            'ip_address' => $ipAddress,
            'app_version' => $validated['app_version'] ?? null,
            'os_version' => $validated['os_version'] ?? null,
            'health' => $validated['health'] ?? null,
            'telemetry' => $validated['telemetry'] ?? null,
            'metadata' => $validated['metadata'] ?? null,
            'checked_in_at' => now(),
            'created_at' => now(),
        ]);

        $deviceUpdates = ['last_seen_at' => now(), 'last_ip_address' => $ipAddress];

        if (isset($validated['app_version'])) {
            $deviceUpdates['app_version'] = $validated['app_version'];
        }

        if (isset($validated['os_version'])) {
            $deviceUpdates['os_version'] = $validated['os_version'];
        }

        if (isset($validated['metadata'])) {
            $deviceUpdates['metadata'] = $validated['metadata'];
        }

        if (isset($validated['capabilities'])) {
            $deviceUpdates['capabilities'] = $validated['capabilities'];
        }

        $device->update($deviceUpdates);

        $checkIn->load('device');

        return $this->success(new DeviceCheckInResource($checkIn), status: Response::HTTP_CREATED);
    }

    public function me(Request $request): JsonResponse
    {
        /** @var StudioApp $studioApp */
        $studioApp = $request->attributes->get('studio_app');

        $device = $this->resolveDevice(
            $studioApp,
            $request->query('uuid'),
            $request->query('external_id')
        );

        if (! $device) {
            return $this->notFound('Device not found.');
        }

        $device->load('deviceType');

        return $this->success(new DeviceResource($device));
    }

    public function updateMe(Request $request): JsonResponse
    {
        /** @var StudioApp $studioApp */
        $studioApp = $request->attributes->get('studio_app');

        $device = $this->resolveDevice(
            $studioApp,
            $request->query('uuid'),
            $request->query('external_id')
        );

        if (! $device) {
            return $this->notFound('Device not found.');
        }

        $validated = $request->validate([
            'name' => ['nullable', 'string', 'max:255'],
            'app_version' => ['nullable', 'string', 'max:100'],
            'os_version' => ['nullable', 'string', 'max:100'],
            'metadata' => ['nullable', 'array'],
            'capabilities' => ['nullable', 'array'],
        ]);

        $device->update(array_filter($validated, fn ($v) => $v !== null));
        $device->load('deviceType');

        return $this->success(new DeviceResource($device));
    }

    private function resolveDevice(StudioApp $studioApp, ?string $uuid, ?string $externalId): ?Device
    {
        if ($uuid !== null) {
            return Device::where('studio_app_id', $studioApp->id)
                ->where('uuid', $uuid)
                ->first();
        }

        if ($externalId !== null) {
            return Device::where('studio_app_id', $studioApp->id)
                ->where('external_id', $externalId)
                ->first();
        }

        return null;
    }
}
