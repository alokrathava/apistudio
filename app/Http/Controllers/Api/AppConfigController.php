<?php

namespace App\Http\Controllers\Api;

use App\Enums\StudioAppStatus;
use App\Http\Concerns\ApiResponds;
use App\Http\Controllers\Controller;
use App\Models\AppSetting;
use App\Models\FeatureFlag;
use App\Models\StudioApp;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AppConfigController extends Controller
{
    use ApiResponds;

    public function status(Request $request): JsonResponse
    {
        /** @var StudioApp $studioApp */
        $studioApp = $request->attributes->get('studio_app');

        $maintenanceMessage = $studioApp->appSettings()
            ->where('key', 'maintenance_message')
            ->where('is_public', true)
            ->where('is_encrypted', false)
            ->first();

        $minimumAppVersion = $studioApp->appSettings()
            ->where('key', 'minimum_app_version')
            ->where('is_public', true)
            ->where('is_encrypted', false)
            ->first();

        $latestAppVersion = $studioApp->appSettings()
            ->where('key', 'latest_app_version')
            ->where('is_public', true)
            ->where('is_encrypted', false)
            ->first();

        $forceUpdate = $studioApp->appSettings()
            ->where('key', 'force_update')
            ->where('is_public', true)
            ->where('is_encrypted', false)
            ->first();

        return $this->success([
            'name' => $studioApp->name,
            'api_namespace' => $studioApp->api_namespace,
            'status' => $studioApp->status->value,
            'is_enabled' => $studioApp->is_enabled,
            'maintenance' => $studioApp->status === StudioAppStatus::Maintenance,
            'maintenance_message' => $maintenanceMessage ? self::castSettingValue($maintenanceMessage) : null,
            'minimum_app_version' => $minimumAppVersion ? self::castSettingValue($minimumAppVersion) : null,
            'latest_app_version' => $latestAppVersion ? self::castSettingValue($latestAppVersion) : null,
            'force_update' => $forceUpdate ? self::castSettingValue($forceUpdate) : null,
        ]);
    }

    public function settings(Request $request): JsonResponse
    {
        /** @var StudioApp $studioApp */
        $studioApp = $request->attributes->get('studio_app');

        $settings = $studioApp->appSettings()
            ->where('is_public', true)
            ->where('is_encrypted', false)
            ->orderBy('sort_order')
            ->get()
            ->map(fn (AppSetting $setting): array => [
                'key' => $setting->key,
                'label' => $setting->label,
                'value' => self::castSettingValue($setting),
                'type' => $setting->type,
                'group' => $setting->group,
            ]);

        return $this->success(['settings' => $settings]);
    }

    public function featureFlags(Request $request): JsonResponse
    {
        /** @var StudioApp $studioApp */
        $studioApp = $request->attributes->get('studio_app');

        $flags = $studioApp->featureFlags()
            ->where('is_public', true)
            ->get()
            ->map(fn (FeatureFlag $flag): array => [
                'key' => $flag->key,
                'name' => $flag->name,
                'is_enabled' => $flag->is_enabled,
                'is_active' => $flag->isActive(),
                'rollout_percentage' => $flag->rollout_percentage,
                'starts_at' => $flag->starts_at?->toIso8601String(),
                'ends_at' => $flag->ends_at?->toIso8601String(),
            ]);

        return $this->success(['feature_flags' => $flags]);
    }

    private static function castSettingValue(AppSetting $setting): mixed
    {
        $raw = $setting->value;

        if ($raw === null) {
            return null;
        }

        return match ($setting->type) {
            'integer' => (int) $raw,
            'float' => (float) $raw,
            'boolean' => (bool) filter_var($raw, FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE),
            'json', 'array' => $raw,
            default => (string) $raw,
        };
    }
}
