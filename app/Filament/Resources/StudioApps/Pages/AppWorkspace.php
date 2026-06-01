<?php

namespace App\Filament\Resources\StudioApps\Pages;

use App\Filament\Resources\AppHealthAlertNotifications\AppHealthAlertNotificationResource;
use App\Filament\Resources\AppHealthAlerts\AppHealthAlertResource;
use App\Filament\Resources\StudioApps\StudioAppResource;
use App\Models\ApiRequestLog;
use App\Models\AppHealthAlert;
use App\Models\AppHealthAlertNotification;
use App\Models\DeviceCheckIn;
use App\Models\DynamicEntity;
use App\Models\StudioApp;
use App\Models\User;
use App\Services\Health\AppHealthNotificationSettings;
use App\Services\Health\AppHealthThresholds;
use Filament\Actions\Action;
use Filament\Resources\Pages\Concerns\InteractsWithRecord;
use Filament\Resources\Pages\Page;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AppWorkspace extends Page
{
    use InteractsWithRecord;

    protected static string $resource = StudioAppResource::class;

    protected string $view = 'filament.resources.studio-apps.pages.app-workspace';

    // ─── Health dashboard state ────────────────────────────────────────────────

    public string $healthTimeRange = '24h';

    // ─── Test Console state ────────────────────────────────────────────────────

    public string $selectedEndpointKey = '';

    public string $testBearerToken = '';

    public string $testRequestBody = '';

    public ?int $testResponseStatus = null;

    public string $testResponseBody = '';

    public ?float $testResponseDurationMs = null;

    public ?string $testResponseTimestamp = null;

    public ?string $testError = null;

    public bool $testWasSent = false;

    public bool $confirmDestructive = false;

    public ?int $testMatchingLogId = null;

    public ?int $testMatchingLogStatusCode = null;

    public ?int $testMatchingLogDurationMs = null;

    public function mount(string|int $record): void
    {
        $this->record = StudioApp::withTrashed()
            ->with([
                'appModules',
                'appKeys',
                'appUserMemberships',
                'appSettings',
                'featureFlags',
                'mediaCollections',
                'deviceTypes',
                'dynamicEntities.dynamicFields',
                'clientAccount',
            ])
            ->findOrFail($record);

        $this->authorizeAccess();
    }

    protected function authorizeAccess(): void
    {
        static::authorizeResourceAccess();
    }

    protected function getApp(): StudioApp
    {
        /** @var StudioApp $record */
        $record = $this->getRecord();

        return $record;
    }

    public function getTitle(): string
    {
        return $this->getApp()->name.' — Workspace';
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('create_data_model')
                ->label('Create Data Model')
                ->icon('heroicon-o-table-cells')
                ->color('info')
                ->url(StudioAppResource::getUrl('data-model-builder', ['record' => $this->getApp()]))
                ->visible(fn (): bool => $this->hasModule('dynamic_api')),

            Action::make('download_docs')
                ->label('Download API Docs')
                ->icon('heroicon-o-arrow-down-tray')
                ->color('success')
                ->action(function (): StreamedResponse {
                    $ns = $this->getApp()->api_namespace;
                    $markdown = $this->generateMarkdownDocs();
                    $filename = 'api-docs-'.$ns.'.md';

                    return response()->streamDownload(function () use ($markdown) {
                        echo $markdown;
                    }, $filename, ['Content-Type' => 'text/markdown']);
                }),

            Action::make('edit')
                ->label('Edit API App')
                ->url(StudioAppResource::getUrl('edit', ['record' => $this->getApp()]))
                ->icon('heroicon-o-pencil-square')
                ->color('gray'),
        ];
    }

    public function isJustCreated(): bool
    {
        return request()->query('created') === '1';
    }

    // ─── Computed workspace state ────────────────────────────────────────────

    public function getBaseUrl(): string
    {
        return '/api/'.$this->getApp()->api_namespace;
    }

    /** @return array<string, mixed> */
    public function getEnabledModules(): array
    {
        return $this->getApp()->appModules
            ->where('is_enabled', true)
            ->pluck('module_key')
            ->values()
            ->all();
    }

    public function hasModule(string $key): bool
    {
        return in_array($key, $this->getEnabledModules(), true);
    }

    // ─── Counts ──────────────────────────────────────────────────────────────

    public function getEnabledFeaturesCount(): int
    {
        return $this->getApp()->appModules->where('is_enabled', true)->count();
    }

    public function getApiKeysCount(): int
    {
        return $this->getApp()->appKeys->filter(fn ($k) => $k->isActive())->count();
    }

    public function getActiveUsersCount(): int
    {
        return $this->getApp()->appUserMemberships
            ->where('status.value', 'active')
            ->count();
    }

    public function getSettingsCount(): int
    {
        return $this->getApp()->appSettings->count();
    }

    public function getFeatureFlagsCount(): int
    {
        return $this->getApp()->featureFlags->count();
    }

    public function getDataModelsCount(): int
    {
        return $this->getApp()->dynamicEntities->count();
    }

    public function getMediaCollectionsCount(): int
    {
        return $this->getApp()->mediaCollections->count();
    }

    public function getDeviceTypesCount(): int
    {
        return $this->getApp()->deviceTypes->count();
    }

    public function getApiRequestsTodayCount(): int
    {
        return $this->getApp()->apiRequestLogs()
            ->whereDate('created_at', today())
            ->count();
    }

    public function getApiErrorsTodayCount(): int
    {
        return $this->getApp()->apiRequestLogs()
            ->whereDate('created_at', today())
            ->where('status_code', '>=', 400)
            ->count();
    }

    // ─── Readiness checklist ─────────────────────────────────────────────────

    /**
     * @return array<int, array{label: string, status: string, detail: string}>
     */
    public function getReadinessChecklist(): array
    {
        $ns = $this->getApp()->api_namespace;
        $items = [];

        $items[] = [
            'label' => 'App is active',
            'status' => $this->getApp()->status->value === 'active' ? 'complete' : 'needs_setup',
            'detail' => $this->getApp()->status->value === 'active' ? 'Status is Active' : 'Set status to Active',
        ];

        $items[] = [
            'label' => 'App is enabled',
            'status' => $this->getApp()->is_enabled ? 'complete' : 'needs_setup',
            'detail' => $this->getApp()->is_enabled ? 'Enabled' : 'Enable the app to serve API traffic',
        ];

        $enabledCount = $this->getEnabledFeaturesCount();
        $items[] = [
            'label' => 'At least one feature enabled',
            'status' => $enabledCount > 0 ? 'complete' : 'needs_setup',
            'detail' => $enabledCount > 0 ? "{$enabledCount} feature(s) enabled" : 'Enable a feature under Features',
        ];

        $activeKeys = $this->getApiKeysCount();
        $items[] = [
            'label' => 'API Key exists',
            'status' => $activeKeys > 0 ? 'complete' : 'needs_setup',
            'detail' => $activeKeys > 0 ? "{$activeKeys} active key(s)" : 'Create an API Key for server access',
        ];

        $activeUsers = $this->getActiveUsersCount();
        $items[] = [
            'label' => 'App Access configured',
            'status' => $activeUsers > 0 ? 'complete' : 'needs_setup',
            'detail' => $activeUsers > 0 ? "{$activeUsers} active user(s)" : 'Add App Access for user authentication',
        ];

        if ($this->hasModule('settings')) {
            $count = $this->getSettingsCount();
            $items[] = [
                'label' => 'Settings configured',
                'status' => $count > 0 ? 'complete' : 'needs_setup',
                'detail' => $count > 0 ? "{$count} setting(s)" : 'Add settings under Settings',
            ];
        } else {
            $items[] = [
                'label' => 'Settings module',
                'status' => 'optional',
                'detail' => 'Enable the Settings feature to use /api/'.$ns.'/settings',
            ];
        }

        if ($this->hasModule('feature_flags')) {
            $count = $this->getFeatureFlagsCount();
            $items[] = [
                'label' => 'Feature Flags configured',
                'status' => $count > 0 ? 'complete' : 'needs_setup',
                'detail' => $count > 0 ? "{$count} flag(s)" : 'Add Feature Flags',
            ];
        } else {
            $items[] = [
                'label' => 'Feature Flags module',
                'status' => 'optional',
                'detail' => 'Enable the Feature Flags feature',
            ];
        }

        if ($this->hasModule('dynamic_api')) {
            $entities = $this->getApp()->dynamicEntities;
            $entitiesWithFields = $entities->filter(fn ($e) => $e->dynamicFields->isNotEmpty())->count();
            $items[] = [
                'label' => 'Dynamic API ready',
                'status' => $entitiesWithFields > 0 ? 'complete' : 'needs_setup',
                'detail' => $entitiesWithFields > 0
                    ? "{$entitiesWithFields} Data Model(s) with fields"
                    : ($entities->isEmpty() ? 'Create a Data Model' : 'Add fields to your Data Model(s)'),
            ];
        } else {
            $items[] = [
                'label' => 'Dynamic API module',
                'status' => 'optional',
                'detail' => 'Enable Dynamic API to create Data Models with auto-generated CRUD endpoints',
            ];
        }

        if ($this->hasModule('media')) {
            $count = $this->getMediaCollectionsCount();
            $items[] = [
                'label' => 'Media ready',
                'status' => $count > 0 ? 'complete' : 'needs_setup',
                'detail' => $count > 0 ? "{$count} collection(s)" : 'Create a Media Collection',
            ];
        } else {
            $items[] = [
                'label' => 'Media module',
                'status' => 'optional',
                'detail' => 'Enable Media for file upload endpoints',
            ];
        }

        if ($this->hasModule('devices')) {
            $count = $this->getDeviceTypesCount();
            $items[] = [
                'label' => 'Devices ready',
                'status' => $count > 0 ? 'complete' : 'needs_setup',
                'detail' => $count > 0 ? "{$count} device type(s)" : 'Create a Device Type',
            ];
        } else {
            $items[] = [
                'label' => 'Devices module',
                'status' => 'optional',
                'detail' => 'Enable Devices for device registration and check-in',
            ];
        }

        if ($this->hasModule('observability')) {
            $hasLogs = $this->getApp()->apiRequestLogs()->exists();
            $items[] = [
                'label' => 'Observability active',
                'status' => $hasLogs ? 'complete' : 'needs_setup',
                'detail' => $hasLogs ? 'Request logs present' : 'Waiting for first API request',
            ];
        } else {
            $items[] = [
                'label' => 'Observability module',
                'status' => 'optional',
                'detail' => 'Enable Observability for request logging and diagnostics',
            ];
        }

        $hasSuccess = $this->getApp()->apiRequestLogs()
            ->whereBetween('status_code', [200, 299])
            ->exists();
        $items[] = [
            'label' => 'Successful API request made',
            'status' => $hasSuccess ? 'complete' : 'needs_setup',
            'detail' => $hasSuccess ? 'At least one 2xx response recorded' : 'Test GET '.$this->getBaseUrl().'/status',
        ];

        return $items;
    }

    public function getReadinessState(): string
    {
        $checklist = $this->getReadinessChecklist();
        $required = array_filter($checklist, fn ($i) => $i['status'] !== 'optional');
        $complete = array_filter($required, fn ($i) => $i['status'] === 'complete');
        $total = count($required);
        $done = count($complete);

        if ($done === $total) {
            return 'ready';
        }

        $coreKeys = ['App is active', 'App is enabled'];
        foreach ($coreKeys as $key) {
            foreach ($checklist as $item) {
                if ($item['label'] === $key && $item['status'] !== 'complete') {
                    return 'incomplete';
                }
            }
        }

        if ($done >= (int) ceil($total * 0.5)) {
            return 'setup_required';
        }

        return 'needs_attention';
    }

    // ─── Quick actions ────────────────────────────────────────────────────────

    /**
     * @return array<int, array{label: string, url: string, icon: string, reason: string}>
     */
    public function getQuickActions(): array
    {
        $actions = [];
        $appId = $this->getApp()->id;

        if ($this->getApiKeysCount() === 0) {
            $actions[] = [
                'label' => 'Create API Key',
                'url' => route('filament.admin.resources.app-keys.create'),
                'icon' => 'heroicon-o-key',
                'reason' => 'No active API keys — create one to authenticate server-to-server requests.',
            ];
        }

        if ($this->getActiveUsersCount() === 0) {
            $actions[] = [
                'label' => 'Add App Access',
                'url' => route('filament.admin.resources.app-user-memberships.create'),
                'icon' => 'heroicon-o-user-plus',
                'reason' => 'No app users — add access to allow user authentication.',
            ];
        }

        if ($this->hasModule('dynamic_api') && $this->getApp()->dynamicEntities->isEmpty()) {
            $actions[] = [
                'label' => 'Create Data Model',
                'url' => route('filament.admin.resources.dynamic-entities.create'),
                'icon' => 'heroicon-o-table-cells',
                'reason' => 'Dynamic API is enabled but no Data Models exist yet.',
            ];
        }

        if ($this->hasModule('dynamic_api') && $this->getApp()->dynamicEntities->isNotEmpty()) {
            $withoutFields = $this->getApp()->dynamicEntities->filter(fn ($e) => $e->dynamicFields->isEmpty());
            if ($withoutFields->isNotEmpty()) {
                $entity = $withoutFields->first();
                $actions[] = [
                    'label' => 'Add Fields to "'.$entity->name.'"',
                    'url' => route('filament.admin.resources.dynamic-fields.create'),
                    'icon' => 'heroicon-o-plus-circle',
                    'reason' => "The data model \"{$entity->name}\" has no fields — add fields to complete the schema.",
                ];
            }
        }

        if ($this->hasModule('media') && $this->getMediaCollectionsCount() === 0) {
            $actions[] = [
                'label' => 'Create Media Collection',
                'url' => route('filament.admin.resources.media-collections.create'),
                'icon' => 'heroicon-o-photo',
                'reason' => 'Media module is enabled but no Media Collection exists.',
            ];
        }

        if ($this->hasModule('devices') && $this->getDeviceTypesCount() === 0) {
            $actions[] = [
                'label' => 'Create Device Type',
                'url' => route('filament.admin.resources.device-types.create'),
                'icon' => 'heroicon-o-device-phone-mobile',
                'reason' => 'Devices module is enabled but no Device Type exists.',
            ];
        }

        return $actions;
    }

    // ─── Endpoint groups ──────────────────────────────────────────────────────

    /**
     * @return array<int, array{group: string, endpoints: array<int, array{method: string, path: string, auth: bool, description: string, curl: string, body?: string}>}>
     */
    public function getEndpointGroups(): array
    {
        $ns = $this->getApp()->api_namespace;
        $base = '/api/'.$ns;
        $groups = [];

        $groups[] = [
            'group' => 'Core',
            'endpoints' => [
                [
                    'method' => 'GET',
                    'path' => $base.'/status',
                    'auth' => false,
                    'description' => 'App status and health check',
                    'curl' => $this->buildCurl('GET', $base.'/status', false),
                ],
            ],
        ];

        if ($this->hasModule('auth')) {
            $groups[] = [
                'group' => 'Auth',
                'endpoints' => [
                    [
                        'method' => 'POST',
                        'path' => $base.'/auth/register',
                        'auth' => false,
                        'description' => 'Register a new user',
                        'curl' => $this->buildCurl('POST', $base.'/auth/register', false, '{"name": "Jane Smith", "email": "jane@example.com", "password": "secret"}'),
                        'body' => '{"name": "Jane Smith", "email": "jane@example.com", "password": "secret"}',
                    ],
                    [
                        'method' => 'POST',
                        'path' => $base.'/auth/login',
                        'auth' => false,
                        'description' => 'Login and receive token',
                        'curl' => $this->buildCurl('POST', $base.'/auth/login', false, '{"email": "jane@example.com", "password": "secret"}'),
                        'body' => '{"email": "jane@example.com", "password": "secret"}',
                    ],
                    [
                        'method' => 'POST',
                        'path' => $base.'/auth/logout',
                        'auth' => true,
                        'description' => 'Logout and revoke token',
                        'curl' => $this->buildCurl('POST', $base.'/auth/logout', true),
                    ],
                    [
                        'method' => 'GET',
                        'path' => $base.'/auth/me',
                        'auth' => true,
                        'description' => 'Get authenticated user profile',
                        'curl' => $this->buildCurl('GET', $base.'/auth/me', true),
                    ],
                ],
            ];
        }

        if ($this->hasModule('settings')) {
            $groups[] = [
                'group' => 'Settings',
                'endpoints' => [
                    [
                        'method' => 'GET',
                        'path' => $base.'/settings',
                        'auth' => false,
                        'description' => 'Get public app settings',
                        'curl' => $this->buildCurl('GET', $base.'/settings', false),
                    ],
                ],
            ];
        }

        if ($this->hasModule('feature_flags')) {
            $groups[] = [
                'group' => 'Feature Flags',
                'endpoints' => [
                    [
                        'method' => 'GET',
                        'path' => $base.'/feature-flags',
                        'auth' => false,
                        'description' => 'Get active feature flags',
                        'curl' => $this->buildCurl('GET', $base.'/feature-flags', false),
                    ],
                ],
            ];
        }

        if ($this->hasModule('media')) {
            $mediaUploadBody = null;
            $groups[] = [
                'group' => 'Media',
                'endpoints' => [
                    [
                        'method' => 'POST',
                        'path' => $base.'/media',
                        'auth' => true,
                        'description' => 'Upload a file',
                        'curl' => $this->buildMediaUploadCurl($base.'/media'),
                        'body' => $mediaUploadBody,
                        'is_multipart' => true,
                    ],
                    [
                        'method' => 'GET',
                        'path' => $base.'/media',
                        'auth' => true,
                        'description' => 'List media items',
                        'curl' => $this->buildCurl('GET', $base.'/media', true),
                    ],
                    [
                        'method' => 'GET',
                        'path' => $base.'/media/{media}',
                        'auth' => true,
                        'description' => 'Get media item details',
                        'curl' => $this->buildCurl('GET', $base.'/media/{media}', true),
                    ],
                    [
                        'method' => 'PATCH',
                        'path' => $base.'/media/{media}',
                        'auth' => true,
                        'description' => 'Update media item',
                        'curl' => $this->buildCurl('PATCH', $base.'/media/{media}', true, '{"visibility": "public"}'),
                        'body' => '{"visibility": "public"}',
                    ],
                    [
                        'method' => 'DELETE',
                        'path' => $base.'/media/{media}',
                        'auth' => true,
                        'description' => 'Delete media item',
                        'curl' => $this->buildCurl('DELETE', $base.'/media/{media}', true),
                    ],
                    [
                        'method' => 'GET',
                        'path' => $base.'/media/{media}/download',
                        'auth' => true,
                        'description' => 'Download file',
                        'curl' => $this->buildCurl('GET', $base.'/media/{media}/download', true),
                    ],
                ],
            ];
        }

        if ($this->hasModule('devices')) {
            $groups[] = [
                'group' => 'Devices',
                'endpoints' => [
                    [
                        'method' => 'POST',
                        'path' => $base.'/devices/register',
                        'auth' => false,
                        'description' => 'Register a device',
                        'curl' => $this->buildCurl('POST', $base.'/devices/register', false, '{"device_identifier": "device-uuid-123", "device_type": "tablet", "platform": "ios", "metadata": {}}'),
                        'body' => '{"device_identifier": "device-uuid-123", "device_type": "tablet", "platform": "ios", "metadata": {}}',
                    ],
                    [
                        'method' => 'POST',
                        'path' => $base.'/devices/check-in',
                        'auth' => false,
                        'description' => 'Device check-in',
                        'curl' => $this->buildCurl('POST', $base.'/devices/check-in', false, '{"device_identifier": "device-uuid-123"}'),
                        'body' => '{"device_identifier": "device-uuid-123"}',
                    ],
                    [
                        'method' => 'GET',
                        'path' => $base.'/devices/me',
                        'auth' => false,
                        'description' => 'Get current device',
                        'curl' => $this->buildCurl('GET', $base.'/devices/me', false),
                    ],
                    [
                        'method' => 'PATCH',
                        'path' => $base.'/devices/me',
                        'auth' => false,
                        'description' => 'Update device info',
                        'curl' => $this->buildCurl('PATCH', $base.'/devices/me', false, '{"metadata": {"version": "2.0"}}'),
                        'body' => '{"metadata": {"version": "2.0"}}',
                    ],
                ],
            ];
        }

        if ($this->hasModule('dynamic_api')) {
            $entityEndpoints = [];
            foreach ($this->getApp()->dynamicEntities as $entity) {
                $path = $base.'/entities/'.$entity->api_path;
                $needsAuth = ! $entity->is_public;
                $examplePayload = $this->buildEntityPayload($entity);
                $bodyJson = ! empty($examplePayload) ? json_encode($examplePayload, JSON_PRETTY_PRINT) : null;

                $entityEndpoints[] = [
                    'method' => 'GET',
                    'path' => $path,
                    'auth' => $needsAuth,
                    'description' => "List {$entity->name} records",
                    'curl' => $this->buildCurl('GET', $path, $needsAuth),
                ];

                if ($entity->allow_create) {
                    $entityEndpoints[] = [
                        'method' => 'POST',
                        'path' => $path,
                        'auth' => $needsAuth,
                        'description' => "Create {$entity->name} record",
                        'curl' => $this->buildCurl('POST', $path, $needsAuth, $bodyJson),
                        'body' => $bodyJson,
                    ];
                }

                if ($entity->allow_read) {
                    $entityEndpoints[] = [
                        'method' => 'GET',
                        'path' => $path.'/{record}',
                        'auth' => $needsAuth,
                        'description' => "Get single {$entity->name} record",
                        'curl' => $this->buildCurl('GET', $path.'/{record}', $needsAuth),
                    ];
                }

                if ($entity->allow_update) {
                    $entityEndpoints[] = [
                        'method' => 'PATCH',
                        'path' => $path.'/{record}',
                        'auth' => $needsAuth,
                        'description' => "Update {$entity->name} record",
                        'curl' => $this->buildCurl('PATCH', $path.'/{record}', $needsAuth, $bodyJson),
                        'body' => $bodyJson,
                    ];
                }

                if ($entity->allow_delete) {
                    $entityEndpoints[] = [
                        'method' => 'DELETE',
                        'path' => $path.'/{record}',
                        'auth' => $needsAuth,
                        'description' => "Delete {$entity->name} record",
                        'curl' => $this->buildCurl('DELETE', $path.'/{record}', $needsAuth),
                    ];
                }
            }

            $dynamicGroup = [
                'group' => 'Dynamic API',
                'endpoints' => [
                    [
                        'method' => 'GET',
                        'path' => $base.'/entities',
                        'auth' => false,
                        'description' => 'List available Data Models',
                        'curl' => $this->buildCurl('GET', $base.'/entities', false),
                    ],
                    [
                        'method' => 'GET',
                        'path' => $base.'/entities/{entity}/schema',
                        'auth' => false,
                        'description' => 'Get Data Model schema and fields',
                        'curl' => $this->buildCurl('GET', $base.'/entities/{entity}/schema', false),
                    ],
                ],
            ];
            $dynamicGroup['endpoints'] = array_merge($dynamicGroup['endpoints'], $entityEndpoints);
            $groups[] = $dynamicGroup;
        }

        return $groups;
    }

    // ─── cURL builder ─────────────────────────────────────────────────────────

    private function buildCurl(string $method, string $path, bool $auth, ?string $bodyJson = null): string
    {
        $url = 'https://your-domain.com'.$path;
        $lines = ['curl -X '.$method.' "'.$url.'" \\'];
        $lines[] = '  -H "Accept: application/json" \\';

        if ($auth) {
            $lines[] = '  -H "Authorization: Bearer YOUR_TOKEN" \\';
        }

        if ($bodyJson !== null) {
            $lines[] = '  -H "Content-Type: application/json" \\';
            $indentedJson = '  '.str_replace("\n", "\n  ", $bodyJson);
            $lines[] = "  -d '".$indentedJson."'";
        }

        // Remove trailing backslash from last line
        $last = count($lines) - 1;
        $lines[$last] = rtrim($lines[$last], ' \\');

        return implode("\n", $lines);
    }

    private function buildMediaUploadCurl(string $path): string
    {
        $url = 'https://your-domain.com'.$path;

        return implode("\n", [
            'curl -X POST "'.$url.'" \\',
            '  -H "Accept: application/json" \\',
            '  -H "Authorization: Bearer YOUR_TOKEN" \\',
            '  -F "file=@/path/to/file.pdf" \\',
            '  -F "visibility=private"',
        ]);
    }

    // ─── Example payload builder ──────────────────────────────────────────────

    /**
     * @return array<string, mixed>
     */
    public function buildEntityPayload(DynamicEntity $entity): array
    {
        $apiPath = $entity->api_path;

        // Smart payloads for common Visitor Management entities
        $knownPayloads = [
            'visitors' => [
                'full_name' => 'Priya Shah',
                'email' => 'priya@example.com',
                'company' => 'ABC Logistics',
                'visitor_type' => 'vendor',
                'consent_accepted' => true,
            ],
            'hosts' => [
                'name' => 'Alex Morgan',
                'email' => 'alex@example.com',
                'department' => 'Operations',
                'is_active' => true,
            ],
            'visits' => [
                'visitor_id' => 1,
                'host_email' => 'alex@example.com',
                'purpose' => 'meeting',
                'status' => 'checked_in',
            ],
            'invitations' => [
                'visitor_email' => 'priya@example.com',
                'host_email' => 'alex@example.com',
                'visit_date' => '2026-05-31',
                'qr_code_token' => 'INVITE-12345',
                'status' => 'pending',
            ],
            'consents' => [
                'visitor_id' => 1,
                'notice_version' => 'v1.0',
                'accepted_at' => '2026-05-31T10:30:00Z',
                'consent_text' => 'I agree to the visitor policy.',
            ],
        ];

        if (array_key_exists($apiPath, $knownPayloads)) {
            return $knownPayloads[$apiPath];
        }

        // Build from field definitions
        $payload = [];
        foreach ($entity->dynamicFields as $field) {
            if (! $field->is_required) {
                continue;
            }

            $payload[$field->key] = match ($field->type->value) {
                'string' => 'Example text',
                'text' => 'Example long text',
                'integer' => 123,
                'float' => 99.99,
                'boolean' => true,
                'date' => '2026-05-31',
                'datetime' => '2026-05-31T10:30:00Z',
                'email' => 'user@example.com',
                'url' => 'https://example.com',
                'enum' => ! empty($field->options) && is_array($field->options) ? ($field->options[0] ?? 'option_value') : 'option_value',
                'json' => ['key' => 'value'],
                'array' => ['value'],
                'media_id' => 1,
                default => 'value',
            };
        }

        return $payload;
    }

    // ─── Generated API docs ───────────────────────────────────────────────────

    /**
     * @return array<int, array{title: string, content: string, section: string}>
     */
    public function getApiDocSections(): array
    {
        $ns = $this->getApp()->api_namespace;
        $base = '/api/'.$ns;
        $sections = [];

        // 1. Getting Started
        $enabledFeatures = collect($this->getEnabledModules())
            ->map(fn ($m) => ucwords(str_replace('_', ' ', $m)))
            ->join(', ');

        $sections[] = [
            'title' => 'Getting Started',
            'section' => 'getting_started',
            'content' => implode("\n", [
                '**App:** '.$this->getApp()->name,
                '**API Namespace:** `'.$ns.'`',
                '',
                'Start by calling the status endpoint (no auth required):',
                '```',
                $this->buildCurl('GET', $base.'/status', false),
                '```',
                '',
                'A `200 OK` response confirms the API is live.',
            ]),
        ];

        // 2. Base URL
        $sections[] = [
            'title' => 'Base URL',
            'section' => 'base_url',
            'content' => implode("\n", [
                '```',
                $base,
                '```',
                '',
                'All endpoints are relative to this base path. Replace `your-domain.com` with your actual deployment domain.',
            ]),
        ];

        // 3. Authentication
        if ($this->hasModule('auth')) {
            $sections[] = [
                'title' => 'Authentication',
                'section' => 'authentication',
                'content' => implode("\n", [
                    'This API uses **Bearer token** authentication.',
                    '',
                    'Include the token in every authenticated request:',
                    '```',
                    'Authorization: Bearer YOUR_TOKEN',
                    '```',
                    '',
                    '**Register**',
                    '```',
                    $this->buildCurl('POST', $base.'/auth/register', false, '{"name": "Jane Smith", "email": "jane@example.com", "password": "secret"}'),
                    '```',
                    '',
                    '**Login** — returns your `token`',
                    '```',
                    $this->buildCurl('POST', $base.'/auth/login', false, '{"email": "jane@example.com", "password": "secret"}'),
                    '```',
                    '',
                    'Response: `{ "token": "...", "user": { ... } }`',
                    '',
                    '**Get Profile**',
                    '```',
                    $this->buildCurl('GET', $base.'/auth/me', true),
                    '```',
                    '',
                    '**Logout**',
                    '```',
                    $this->buildCurl('POST', $base.'/auth/logout', true),
                    '```',
                ]),
            ];
        } else {
            $sections[] = [
                'title' => 'Authentication',
                'section' => 'authentication',
                'content' => 'Authentication module is not enabled for this app. Enable the **Auth** feature to add user registration, login, and token management.',
            ];
        }

        // 4. Enabled Features
        $sections[] = [
            'title' => 'Enabled Features',
            'section' => 'enabled_features',
            'content' => implode("\n", [
                'The following features are enabled for this app:',
                '',
                empty($this->getEnabledModules())
                    ? '_(none — enable features under App Modules)_'
                    : collect($this->getEnabledModules())
                        ->map(fn ($m) => '- **'.ucwords(str_replace('_', ' ', $m)).'**')
                        ->join("\n"),
            ]),
        ];

        // 5. Settings API
        if ($this->hasModule('settings')) {
            $settings = $this->getApp()->publicSettings;
            $settingsList = $settings->isNotEmpty()
                ? $settings->map(fn ($s) => "| `{$s->key}` | {$s->value} |")->join("\n")
                : '| _(none yet)_ | — |';

            $sections[] = [
                'title' => 'Settings API',
                'section' => 'settings',
                'content' => implode("\n", [
                    '**Endpoint:** `GET '.$base.'/settings`',
                    '**Auth required:** No',
                    '',
                    '```',
                    $this->buildCurl('GET', $base.'/settings', false),
                    '```',
                    '',
                    '**Public Settings:**',
                    '| Key | Value |',
                    '|-----|-------|',
                    $settingsList,
                    '',
                    '**Example response:**',
                    '```json',
                    '{ "settings": { "key": "value" } }',
                    '```',
                ]),
            ];
        }

        // 6. Feature Flags API
        if ($this->hasModule('feature_flags')) {
            $flags = $this->getApp()->publicFeatureFlags;
            $flagList = $flags->isNotEmpty()
                ? $flags->map(fn ($f) => "| `{$f->key}` | ".($f->is_active ? 'enabled' : 'disabled').' |')->join("\n")
                : '| _(none yet)_ | — |';

            $sections[] = [
                'title' => 'Feature Flags API',
                'section' => 'feature_flags',
                'content' => implode("\n", [
                    '**Endpoint:** `GET '.$base.'/feature-flags`',
                    '**Auth required:** No',
                    '',
                    '```',
                    $this->buildCurl('GET', $base.'/feature-flags', false),
                    '```',
                    '',
                    '**Flags:**',
                    '| Key | Status |',
                    '|-----|--------|',
                    $flagList,
                    '',
                    '**Example response:**',
                    '```json',
                    '{ "flags": { "flag_key": true } }',
                    '```',
                ]),
            ];
        }

        // 7. Media API
        if ($this->hasModule('media')) {
            $sections[] = [
                'title' => 'Media API',
                'section' => 'media',
                'content' => implode("\n", [
                    'All media endpoints require authentication.',
                    '',
                    '| Method | Endpoint | Description |',
                    '|--------|----------|-------------|',
                    '| POST | `'.$base.'/media` | Upload file |',
                    '| GET | `'.$base.'/media` | List media |',
                    '| GET | `'.$base.'/media/{id}` | Get item |',
                    '| PATCH | `'.$base.'/media/{id}` | Update item |',
                    '| DELETE | `'.$base.'/media/{id}` | Delete item |',
                    '| GET | `'.$base.'/media/{id}/download` | Download file |',
                    '',
                    '**Upload a file:**',
                    '```',
                    $this->buildMediaUploadCurl($base.'/media'),
                    '```',
                ]),
            ];
        }

        // 8. Devices API
        if ($this->hasModule('devices')) {
            $sections[] = [
                'title' => 'Devices API',
                'section' => 'devices',
                'content' => implode("\n", [
                    '| Method | Endpoint | Auth | Description |',
                    '|--------|----------|------|-------------|',
                    '| POST | `'.$base.'/devices/register` | No | Register device |',
                    '| POST | `'.$base.'/devices/check-in` | No | Device check-in |',
                    '| GET | `'.$base.'/devices/me` | No | Get device |',
                    '| PATCH | `'.$base.'/devices/me` | No | Update device |',
                    '',
                    '**Register a device:**',
                    '```',
                    $this->buildCurl('POST', $base.'/devices/register', false, '{"device_identifier": "device-uuid-123", "device_type": "tablet", "platform": "ios", "metadata": {}}'),
                    '```',
                ]),
            ];
        }

        // 9. Dynamic Entity docs
        foreach ($this->getApp()->dynamicEntities as $entity) {
            $path = $base.'/entities/'.$entity->api_path;
            $fields = $entity->dynamicFields;
            $needsAuth = ! $entity->is_public;

            $fieldTable = $fields->map(function ($f) {
                $req = $f->is_required ? 'yes' : 'no';
                $type = $f->type->value;
                $opts = ($f->type->value === 'enum' && ! empty($f->options)) ? ' ('.implode('|', (array) $f->options).')' : '';

                return "| `{$f->key}` | {$f->label} | {$type}{$opts} | {$req} |";
            })->join("\n");

            $examplePayload = $this->buildEntityPayload($entity);
            $bodyJson = ! empty($examplePayload) ? json_encode($examplePayload, JSON_PRETTY_PRINT) : null;

            $actions = array_filter([
                $entity->allow_create ? 'Create' : null,
                $entity->allow_read ? 'Read' : null,
                $entity->allow_update ? 'Update' : null,
                $entity->allow_delete ? 'Delete' : null,
            ]);

            $content = implode("\n", [
                '**API Path:** `'.$path.'`',
                '**Auth required:** '.($needsAuth ? 'Yes (Bearer token)' : 'No (public)'),
                '**Allowed actions:** '.(empty($actions) ? 'None' : implode(', ', $actions)),
                '',
                '**Fields:**',
                '| Key | Label | Type | Required |',
                '|-----|-------|------|----------|',
                $fieldTable ?: '| — | No fields yet | — | — |',
                '',
                '**Endpoints:**',
                '| Method | Path | Description |',
                '|--------|------|-------------|',
                "| GET | `{$path}` | List records |",
                $entity->allow_create ? "| POST | `{$path}` | Create record |" : '',
                $entity->allow_read ? "| GET | `{$path}/{record}` | Get record |" : '',
                $entity->allow_update ? "| PATCH | `{$path}/{record}` | Update record |" : '',
                $entity->allow_delete ? "| DELETE | `{$path}/{record}` | Delete record |" : '',
            ]);

            if ($entity->allow_create && $bodyJson !== null) {
                $content .= "\n\n**Example create request:**\n```\n".$this->buildCurl('POST', $path, $needsAuth, $bodyJson)."\n```";
            }

            $sections[] = [
                'title' => 'Data Model: '.$entity->name,
                'section' => 'entity_'.$entity->api_path,
                'content' => $content,
            ];
        }

        // 10. Response Format
        $sections[] = [
            'title' => 'Response Format',
            'section' => 'response_format',
            'content' => implode("\n", [
                'All responses are JSON. Successful responses return HTTP 2xx:',
                '',
                '```json',
                '{',
                '  "data": { ... }',
                '}',
                '```',
                '',
                'List responses include pagination:',
                '```json',
                '{',
                '  "data": [ ... ],',
                '  "meta": { "current_page": 1, "last_page": 5, "per_page": 15, "total": 75 },',
                '  "links": { "first": "...", "last": "...", "prev": null, "next": "..." }',
                '}',
                '```',
            ]),
        ];

        // 11. Error Codes
        $sections[] = [
            'title' => 'Error Codes',
            'section' => 'error_codes',
            'content' => implode("\n", [
                '| Status | Meaning |',
                '|--------|---------|',
                '| 200 | OK — request succeeded |',
                '| 201 | Created — resource created |',
                '| 400 | Bad Request — invalid input |',
                '| 401 | Unauthorized — missing or invalid token |',
                '| 403 | Forbidden — insufficient permissions |',
                '| 404 | Not Found — resource does not exist |',
                '| 422 | Unprocessable — validation failed |',
                '| 429 | Too Many Requests — rate limit exceeded |',
                '| 500 | Server Error — contact support |',
                '',
                '**Error response shape:**',
                '```json',
                '{',
                '  "message": "The given data was invalid.",',
                '  "errors": {',
                '    "field": ["Validation error message"]',
                '  }',
                '}',
                '```',
            ]),
        ];

        // 12. Rate Limits
        $sections[] = [
            'title' => 'Rate Limits',
            'section' => 'rate_limits',
            'content' => implode("\n", [
                'API requests are subject to rate limiting. When the limit is exceeded, the API returns:',
                '',
                '- **HTTP 429** Too Many Requests',
                '- `Retry-After` header indicating when to retry',
                '',
                'Check your app\'s rate limit configuration in the App Settings.',
            ]),
        ];

        return $sections;
    }

    // ─── Markdown docs export ─────────────────────────────────────────────────

    public function generateMarkdownDocs(): string
    {
        $ns = $this->getApp()->api_namespace;
        $appName = $this->getApp()->name;
        $date = now()->format('Y-m-d');

        $lines = [
            "# {$appName} — API Documentation",
            '',
            "> Generated by API Studio on {$date}. Namespace: `{$ns}`",
            '',
            '---',
            '',
        ];

        foreach ($this->getApiDocSections() as $section) {
            $lines[] = '## '.$section['title'];
            $lines[] = '';
            $lines[] = $section['content'];
            $lines[] = '';
            $lines[] = '---';
            $lines[] = '';
        }

        return implode("\n", $lines);
    }

    // ─── Next steps ───────────────────────────────────────────────────────────

    public function getNextStep(): string
    {
        if ($this->getApp()->status->value !== 'active') {
            return 'Set the app status to Active to start serving API traffic.';
        }

        if (! $this->getApp()->is_enabled) {
            return 'Enable the app to allow API requests.';
        }

        if ($this->getEnabledFeaturesCount() === 0) {
            return 'Enable your first feature under Features — try Auth, Settings, or Dynamic API.';
        }

        if ($this->getApiKeysCount() === 0) {
            return 'Create an API Key to authenticate server-to-server requests.';
        }

        if ($this->hasModule('auth') && $this->getActiveUsersCount() === 0) {
            return 'Add App Access to allow your first user to authenticate.';
        }

        if ($this->hasModule('dynamic_api')) {
            $entities = $this->getApp()->dynamicEntities;
            if ($entities->isEmpty()) {
                return 'Create your first Data Model to generate CRUD endpoints automatically.';
            }

            $withoutFields = $entities->filter(fn ($e) => $e->dynamicFields->isEmpty());
            if ($withoutFields->isNotEmpty()) {
                return "Add fields to your Data Model \"{$withoutFields->first()->name}\" to complete the API schema.";
            }
        }

        $hasSuccess = $this->getApp()->apiRequestLogs()
            ->whereBetween('status_code', [200, 299])
            ->exists();

        if (! $hasSuccess) {
            return 'Test your status endpoint: GET '.$this->getBaseUrl().'/status — no auth required.';
        }

        return 'Your API App is ready. Copy the base URL or review the API Docs below.';
    }

    // ─── Visitor Management guidance ──────────────────────────────────────────

    /**
     * @return array<string, mixed>
     */
    public function getVisitorManagementGuide(): array
    {
        return [
            'features' => ['Auth', 'Settings', 'Feature Flags', 'Media', 'Devices', 'Dynamic API', 'Observability'],
            'settings' => [
                ['key' => 'support_email', 'example' => 'support@yourdomain.com'],
                ['key' => 'privacy_policy_url', 'example' => 'https://yourdomain.com/privacy'],
                ['key' => 'default_retention_days', 'example' => '90'],
                ['key' => 'consent_required', 'example' => 'true'],
                ['key' => 'host_notification_enabled', 'example' => 'true'],
            ],
            'feature_flags' => [
                'qr_pre_registration',
                'host_notifications',
                'visitor_badges',
                'consent_capture',
                'offline_checkin_queue',
            ],
            'data_models' => [
                [
                    'name' => 'visitors',
                    'fields' => 'full_name, email, phone, company, visitor_type, consent_accepted',
                    'endpoint' => $this->getBaseUrl().'/entities/visitors',
                    'example_payload' => json_encode([
                        'full_name' => 'Priya Shah',
                        'email' => 'priya@example.com',
                        'company' => 'ABC Logistics',
                        'visitor_type' => 'vendor',
                        'consent_accepted' => true,
                    ], JSON_PRETTY_PRINT),
                ],
                [
                    'name' => 'hosts',
                    'fields' => 'name, email, department, phone, is_active',
                    'endpoint' => $this->getBaseUrl().'/entities/hosts',
                    'example_payload' => json_encode([
                        'name' => 'Alex Morgan',
                        'email' => 'alex@example.com',
                        'department' => 'Operations',
                        'is_active' => true,
                    ], JSON_PRETTY_PRINT),
                ],
                [
                    'name' => 'visits',
                    'fields' => 'visitor_id, host_email, purpose, status, check_in_at, check_out_at',
                    'endpoint' => $this->getBaseUrl().'/entities/visits',
                    'example_payload' => json_encode([
                        'visitor_id' => 1,
                        'host_email' => 'alex@example.com',
                        'purpose' => 'meeting',
                        'status' => 'checked_in',
                    ], JSON_PRETTY_PRINT),
                ],
                [
                    'name' => 'invitations',
                    'fields' => 'visitor_email, host_email, visit_date, qr_code_token, status',
                    'endpoint' => $this->getBaseUrl().'/entities/invitations',
                    'example_payload' => json_encode([
                        'visitor_email' => 'priya@example.com',
                        'host_email' => 'alex@example.com',
                        'visit_date' => '2026-05-31',
                        'qr_code_token' => 'INVITE-12345',
                        'status' => 'pending',
                    ], JSON_PRETTY_PRINT),
                ],
                [
                    'name' => 'consents',
                    'fields' => 'visitor_id, notice_version, accepted_at, consent_text',
                    'endpoint' => $this->getBaseUrl().'/entities/consents',
                    'example_payload' => json_encode([
                        'visitor_id' => 1,
                        'notice_version' => 'v1.0',
                        'accepted_at' => '2026-05-31T10:30:00Z',
                        'consent_text' => 'I agree to the visitor policy.',
                    ], JSON_PRETTY_PRINT),
                ],
            ],
        ];
    }

    public function showVisitorManagementGuide(): bool
    {
        return str_contains(strtolower($this->getApp()->api_namespace), 'visitor')
            || str_contains(strtolower($this->getApp()->name), 'visitor');
    }

    // ─── Test Console ─────────────────────────────────────────────────────────

    /**
     * @return array<string, array{
     *   key: string,
     *   group: string,
     *   label: string,
     *   method: string,
     *   path: string,
     *   auth: bool,
     *   body: string|null,
     *   destructive: bool,
     *   multipart: bool,
     *   testable: bool,
     *   disabled_reason: string|null,
     *   description: string,
     * }>
     */
    public function getTestableEndpoints(): array
    {
        $ns = $this->getApp()->api_namespace;
        $base = '/api/'.$ns;
        $endpoints = [];

        $endpoints['status'] = [
            'key' => 'status',
            'group' => 'Status',
            'label' => 'GET — App status',
            'method' => 'GET',
            'path' => $base.'/status',
            'auth' => false,
            'body' => null,
            'destructive' => false,
            'multipart' => false,
            'testable' => true,
            'disabled_reason' => null,
            'description' => 'App status and health check',
        ];

        if ($this->hasModule('auth')) {
            $endpoints['auth.register'] = [
                'key' => 'auth.register',
                'group' => 'Auth',
                'label' => 'POST — Register user',
                'method' => 'POST',
                'path' => $base.'/auth/register',
                'auth' => false,
                'body' => json_encode(['name' => 'Jane Smith', 'email' => 'jane@example.com', 'password' => 'secret'], JSON_PRETTY_PRINT),
                'destructive' => false,
                'multipart' => false,
                'testable' => true,
                'disabled_reason' => null,
                'description' => 'Register a new user account',
            ];
            $endpoints['auth.login'] = [
                'key' => 'auth.login',
                'group' => 'Auth',
                'label' => 'POST — Login',
                'method' => 'POST',
                'path' => $base.'/auth/login',
                'auth' => false,
                'body' => json_encode(['email' => 'jane@example.com', 'password' => 'secret'], JSON_PRETTY_PRINT),
                'destructive' => false,
                'multipart' => false,
                'testable' => true,
                'disabled_reason' => null,
                'description' => 'Login and receive Bearer token',
            ];
            $endpoints['auth.me'] = [
                'key' => 'auth.me',
                'group' => 'Auth',
                'label' => 'GET — Profile (auth required)',
                'method' => 'GET',
                'path' => $base.'/auth/me',
                'auth' => true,
                'body' => null,
                'destructive' => false,
                'multipart' => false,
                'testable' => true,
                'disabled_reason' => null,
                'description' => 'Get authenticated user profile',
            ];
            $endpoints['auth.logout'] = [
                'key' => 'auth.logout',
                'group' => 'Auth',
                'label' => 'POST — Logout (revokes token)',
                'method' => 'POST',
                'path' => $base.'/auth/logout',
                'auth' => true,
                'body' => null,
                'destructive' => true,
                'multipart' => false,
                'testable' => true,
                'disabled_reason' => null,
                'description' => 'Logout and permanently revoke the provided Bearer token',
            ];
        }

        if ($this->hasModule('settings')) {
            $endpoints['settings.get'] = [
                'key' => 'settings.get',
                'group' => 'Settings',
                'label' => 'GET — App settings',
                'method' => 'GET',
                'path' => $base.'/settings',
                'auth' => false,
                'body' => null,
                'destructive' => false,
                'multipart' => false,
                'testable' => true,
                'disabled_reason' => null,
                'description' => 'Get public app settings',
            ];
        }

        if ($this->hasModule('feature_flags')) {
            $endpoints['feature_flags.get'] = [
                'key' => 'feature_flags.get',
                'group' => 'Feature Flags',
                'label' => 'GET — Feature flags',
                'method' => 'GET',
                'path' => $base.'/feature-flags',
                'auth' => false,
                'body' => null,
                'destructive' => false,
                'multipart' => false,
                'testable' => true,
                'disabled_reason' => null,
                'description' => 'Get active feature flags',
            ];
        }

        if ($this->hasModule('media')) {
            $endpoints['media.upload'] = [
                'key' => 'media.upload',
                'group' => 'Media',
                'label' => 'POST — Upload file (cURL only)',
                'method' => 'POST',
                'path' => $base.'/media',
                'auth' => true,
                'body' => null,
                'destructive' => false,
                'multipart' => true,
                'testable' => false,
                'disabled_reason' => 'Multipart upload cannot be tested in the console. Use the cURL example from the API Endpoints section.',
                'description' => 'Upload a file (multipart/form-data)',
            ];
            $endpoints['media.list'] = [
                'key' => 'media.list',
                'group' => 'Media',
                'label' => 'GET — List media (auth required)',
                'method' => 'GET',
                'path' => $base.'/media',
                'auth' => true,
                'body' => null,
                'destructive' => false,
                'multipart' => false,
                'testable' => true,
                'disabled_reason' => null,
                'description' => 'List uploaded media items',
            ];
        }

        if ($this->hasModule('devices')) {
            $endpoints['devices.register'] = [
                'key' => 'devices.register',
                'group' => 'Devices',
                'label' => 'POST — Register device',
                'method' => 'POST',
                'path' => $base.'/devices/register',
                'auth' => false,
                'body' => json_encode(['device_identifier' => 'device-uuid-123', 'device_type' => 'tablet', 'platform' => 'ios', 'metadata' => new \stdClass], JSON_PRETTY_PRINT),
                'destructive' => false,
                'multipart' => false,
                'testable' => true,
                'disabled_reason' => null,
                'description' => 'Register a new device',
            ];
            $endpoints['devices.checkin'] = [
                'key' => 'devices.checkin',
                'group' => 'Devices',
                'label' => 'POST — Device check-in',
                'method' => 'POST',
                'path' => $base.'/devices/check-in',
                'auth' => false,
                'body' => json_encode(['device_identifier' => 'device-uuid-123'], JSON_PRETTY_PRINT),
                'destructive' => false,
                'multipart' => false,
                'testable' => true,
                'disabled_reason' => null,
                'description' => 'Record device check-in',
            ];
            $endpoints['devices.me'] = [
                'key' => 'devices.me',
                'group' => 'Devices',
                'label' => 'GET — Get device',
                'method' => 'GET',
                'path' => $base.'/devices/me',
                'auth' => false,
                'body' => null,
                'destructive' => false,
                'multipart' => false,
                'testable' => true,
                'disabled_reason' => null,
                'description' => 'Get current device info',
            ];
        }

        if ($this->hasModule('dynamic_api')) {
            $endpoints['entities.list'] = [
                'key' => 'entities.list',
                'group' => 'Dynamic API',
                'label' => 'GET — List data models',
                'method' => 'GET',
                'path' => $base.'/entities',
                'auth' => false,
                'body' => null,
                'destructive' => false,
                'multipart' => false,
                'testable' => true,
                'disabled_reason' => null,
                'description' => 'List all available Data Models',
            ];

            foreach ($this->getApp()->dynamicEntities as $entity) {
                $entityPath = $base.'/entities/'.$entity->api_path;
                $needsAuth = ! $entity->is_public;
                $examplePayload = $this->buildEntityPayload($entity);
                $bodyJson = ! empty($examplePayload) ? json_encode($examplePayload, JSON_PRETTY_PRINT) : null;

                $listKey = 'entities.'.$entity->api_path.'.list';
                $endpoints[$listKey] = [
                    'key' => $listKey,
                    'group' => 'Dynamic API',
                    'label' => 'GET — List '.$entity->name,
                    'method' => 'GET',
                    'path' => $entityPath,
                    'auth' => $needsAuth,
                    'body' => null,
                    'destructive' => false,
                    'multipart' => false,
                    'testable' => true,
                    'disabled_reason' => null,
                    'description' => 'List all '.$entity->name.' records',
                ];

                if ($entity->allow_create) {
                    $createKey = 'entities.'.$entity->api_path.'.create';
                    $endpoints[$createKey] = [
                        'key' => $createKey,
                        'group' => 'Dynamic API',
                        'label' => 'POST — Create '.$entity->name,
                        'method' => 'POST',
                        'path' => $entityPath,
                        'auth' => $needsAuth,
                        'body' => $bodyJson,
                        'destructive' => false,
                        'multipart' => false,
                        'testable' => true,
                        'disabled_reason' => null,
                        'description' => 'Create a new '.$entity->name.' record',
                    ];
                }

                if ($entity->allow_delete) {
                    $deleteKey = 'entities.'.$entity->api_path.'.delete';
                    $endpoints[$deleteKey] = [
                        'key' => $deleteKey,
                        'group' => 'Dynamic API',
                        'label' => 'DELETE — Delete '.$entity->name.' (needs record ID)',
                        'method' => 'DELETE',
                        'path' => $entityPath.'/{record}',
                        'auth' => $needsAuth,
                        'body' => null,
                        'destructive' => true,
                        'multipart' => false,
                        'testable' => false,
                        'disabled_reason' => 'Requires an existing record ID. Use cURL: DELETE '.$entityPath.'/{id}',
                        'description' => 'Delete a '.$entity->name.' record',
                    ];
                }
            }
        }

        return $endpoints;
    }

    public function getSelectedEndpoint(): ?array
    {
        if ($this->selectedEndpointKey === '') {
            return null;
        }

        return $this->getTestableEndpoints()[$this->selectedEndpointKey] ?? null;
    }

    public function updatedSelectedEndpointKey(): void
    {
        $endpoint = $this->getSelectedEndpoint();
        $this->testRequestBody = $endpoint['body'] ?? '';
        $this->testResponseStatus = null;
        $this->testResponseBody = '';
        $this->testResponseDurationMs = null;
        $this->testResponseTimestamp = null;
        $this->testError = null;
        $this->testWasSent = false;
        $this->confirmDestructive = false;
        $this->testMatchingLogId = null;
        $this->testMatchingLogStatusCode = null;
        $this->testMatchingLogDurationMs = null;
    }

    public function sendTestRequest(): void
    {
        $endpoint = $this->getSelectedEndpoint();

        if ($endpoint === null) {
            $this->testError = 'Please select an endpoint to test.';

            return;
        }

        if (! $endpoint['testable']) {
            $this->testError = $endpoint['disabled_reason'] ?? 'This endpoint cannot be tested in the console.';

            return;
        }

        if ($endpoint['auth'] && trim($this->testBearerToken) === '') {
            $this->testError = 'This endpoint requires authentication. Enter your Bearer token in the Auth section above.';

            return;
        }

        if ($endpoint['destructive'] && ! $this->confirmDestructive) {
            $this->testError = 'This is a destructive action. Check the confirmation box before sending.';

            return;
        }

        $appUrl = rtrim((string) config('app.url', ''), '/');

        if ($appUrl === '' || ! str_starts_with($appUrl, 'http')) {
            $this->testError = 'APP_URL is not configured. Set APP_URL=http://localhost (or your app URL) in .env and restart the server.';

            return;
        }

        $path = $endpoint['path'];
        $url = $appUrl.$path;
        $method = strtoupper($endpoint['method']);

        $headers = ['Accept' => 'application/json'];

        if ($endpoint['auth'] && trim($this->testBearerToken) !== '') {
            $headers['Authorization'] = 'Bearer '.trim($this->testBearerToken);
        }

        $requestData = null;

        if (in_array($method, ['POST', 'PATCH', 'PUT'], true) && trim($this->testRequestBody) !== '') {
            $decoded = json_decode($this->testRequestBody, true);
            if (json_last_error() !== JSON_ERROR_NONE) {
                $this->testError = 'Request body is not valid JSON: '.json_last_error_msg().'. Fix the JSON before sending.';

                return;
            }
            $requestData = $decoded;
        }

        $this->testResponseStatus = null;
        $this->testResponseBody = '';
        $this->testResponseDurationMs = null;
        $this->testResponseTimestamp = null;
        $this->testError = null;
        $this->testMatchingLogId = null;
        $this->testMatchingLogStatusCode = null;
        $this->testMatchingLogDurationMs = null;

        try {
            $start = microtime(true);

            $client = Http::withHeaders($headers)
                ->timeout(15)
                ->connectTimeout(5)
                ->withoutRedirecting();

            $response = match ($method) {
                'GET' => $client->get($url),
                'POST' => $client->post($url, $requestData ?? []),
                'PATCH' => $client->patch($url, $requestData ?? []),
                'PUT' => $client->put($url, $requestData ?? []),
                'DELETE' => $client->delete($url),
                default => null,
            };

            if ($response === null) {
                $this->testError = 'Unsupported HTTP method: '.$method;

                return;
            }

            $this->testWasSent = true;
            $this->testResponseStatus = $response->status();
            $this->testResponseDurationMs = round((microtime(true) - $start) * 1000, 1);
            $this->testResponseTimestamp = now()->format('H:i:s');

            $raw = $response->body();
            $decoded = json_decode($raw, true);

            if (json_last_error() === JSON_ERROR_NONE && $decoded !== null) {
                $formatted = json_encode($decoded, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
                $this->testResponseBody = strlen($formatted) > 8192
                    ? substr($formatted, 0, 8192)."\n\n[Response truncated — showing first 8 KB]"
                    : $formatted;
            } else {
                $this->testResponseBody = strlen($raw) > 8192
                    ? substr($raw, 0, 8192)."\n\n[Response truncated — showing first 8 KB]"
                    : $raw;
            }

            $this->findMatchingLog($method, $path);

        } catch (ConnectionException $e) {
            $this->testError = 'Connection failed: make sure APP_URL is set correctly and your app server is running. ('.$e->getMessage().')';
        } catch (\Exception $e) {
            $this->testError = 'Unexpected error: '.$e->getMessage();
        }
    }

    private function findMatchingLog(string $method, string $path): void
    {
        $log = ApiRequestLog::where('studio_app_id', $this->getApp()->id)
            ->where('method', strtoupper($method))
            ->where('path', $path)
            ->where('created_at', '>=', now()->subSeconds(30))
            ->latest('created_at')
            ->first();

        if ($log) {
            $this->testMatchingLogId = $log->id;
            $this->testMatchingLogStatusCode = $log->status_code;
            $this->testMatchingLogDurationMs = $log->duration_ms;
        }
    }

    // ─── Recent activity ──────────────────────────────────────────────────────

    /**
     * @return Collection<int, ApiRequestLog>
     */
    public function getRecentApiLogs()
    {
        return $this->getApp()->apiRequestLogs()
            ->orderByDesc('created_at')
            ->limit(10)
            ->get();
    }

    /**
     * @return Collection<int, DeviceCheckIn>
     */
    public function getRecentCheckIns()
    {
        if (! $this->hasModule('devices')) {
            return collect();
        }

        return $this->getApp()->deviceCheckIns()
            ->with('device')
            ->orderByDesc('created_at')
            ->limit(5)
            ->get();
    }

    // ─── API Health Dashboard ─────────────────────────────────────────────────

    protected function getHealthCutoff(): Carbon
    {
        return match ($this->healthTimeRange) {
            '1h' => now()->subHour(),
            '7d' => now()->subDays(7),
            '30d' => now()->subDays(30),
            default => now()->subDay(),
        };
    }

    /**
     * @return array{
     *   total: int,
     *   successful: int,
     *   client_errors: int,
     *   server_errors: int,
     *   error_rate: float,
     *   avg_duration_ms: int|null,
     *   max_duration_ms: int|null,
     *   last_request_at: string|null,
     * }
     */
    public function getHealthMetrics(): array
    {
        $cutoff = $this->getHealthCutoff();
        $base = $this->getApp()->apiRequestLogs()->where('created_at', '>=', $cutoff);

        $total = $base->count();

        if ($total === 0) {
            return [
                'total' => 0,
                'successful' => 0,
                'client_errors' => 0,
                'server_errors' => 0,
                'error_rate' => 0.0,
                'avg_duration_ms' => null,
                'max_duration_ms' => null,
                'last_request_at' => null,
            ];
        }

        $successful = (clone $base)->whereBetween('status_code', [200, 299])->count();
        $clientErrors = (clone $base)->whereBetween('status_code', [400, 499])->count();
        $serverErrors = (clone $base)->whereBetween('status_code', [500, 599])->count();
        $errors = $clientErrors + $serverErrors;
        $errorRate = round(($errors / $total) * 100, 1);

        $withDuration = (clone $base)->whereNotNull('duration_ms');
        $avgDuration = $withDuration->avg('duration_ms');
        $maxDuration = $withDuration->max('duration_ms');
        $lastRequestAt = $base->max('created_at');

        return [
            'total' => $total,
            'successful' => $successful,
            'client_errors' => $clientErrors,
            'server_errors' => $serverErrors,
            'error_rate' => $errorRate,
            'avg_duration_ms' => $avgDuration !== null ? (int) round($avgDuration) : null,
            'max_duration_ms' => $maxDuration !== null ? (int) $maxDuration : null,
            'last_request_at' => $lastRequestAt,
        ];
    }

    public function getHealthState(): string
    {
        $metrics = $this->getHealthMetrics();

        if ($metrics['total'] === 0) {
            return 'no_traffic';
        }

        $errorRate = $metrics['error_rate'];
        $serverErrors = $metrics['server_errors'];
        $total = $metrics['total'];
        $avgDuration = $metrics['avg_duration_ms'];
        $serverErrorRate = ($serverErrors / $total) * 100;

        if ($errorRate > 15 || $serverErrorRate > 5 || ($avgDuration !== null && $avgDuration > 2500)) {
            return 'critical';
        }

        if ($errorRate >= 5 || $serverErrors > 0 || ($avgDuration !== null && $avgDuration >= 1000)) {
            return 'warning';
        }

        return 'healthy';
    }

    /**
     * @return array<int, array{label: string, count: int, percentage: float, color: string}>
     */
    public function getStatusCodeBreakdown(): array
    {
        $cutoff = $this->getHealthCutoff();

        $rows = $this->getApp()->apiRequestLogs()
            ->where('created_at', '>=', $cutoff)
            ->selectRaw('status_code, count(*) as cnt')
            ->groupBy('status_code')
            ->get();

        $total = $rows->sum('cnt');

        $families = [
            '2xx' => ['label' => '2xx Success', 'count' => 0, 'color' => 'success'],
            '3xx' => ['label' => '3xx Redirect', 'count' => 0, 'color' => 'info'],
            '4xx' => ['label' => '4xx Client Error', 'count' => 0, 'color' => 'warning'],
            '5xx' => ['label' => '5xx Server Error', 'count' => 0, 'color' => 'danger'],
            'other' => ['label' => 'Unknown', 'count' => 0, 'color' => 'gray'],
        ];

        foreach ($rows as $row) {
            $code = (int) $row->status_code;

            if ($code >= 200 && $code < 300) {
                $families['2xx']['count'] += $row->cnt;
            } elseif ($code >= 300 && $code < 400) {
                $families['3xx']['count'] += $row->cnt;
            } elseif ($code >= 400 && $code < 500) {
                $families['4xx']['count'] += $row->cnt;
            } elseif ($code >= 500 && $code < 600) {
                $families['5xx']['count'] += $row->cnt;
            } else {
                $families['other']['count'] += $row->cnt;
            }
        }

        return array_values(array_map(function (array $f) use ($total): array {
            $f['percentage'] = $total > 0 ? round(($f['count'] / $total) * 100, 1) : 0.0;

            return $f;
        }, $families));
    }

    /**
     * @return array<int, array{bucket: string, total: int, errors: int}>
     */
    public function getRequestTrend(): array
    {
        $cutoff = $this->getHealthCutoff();

        $logs = $this->getApp()->apiRequestLogs()
            ->where('created_at', '>=', $cutoff)
            ->orderBy('created_at')
            ->get(['created_at', 'status_code']);

        $buckets = [];

        foreach ($logs as $log) {
            $key = match ($this->healthTimeRange) {
                '1h' => $log->created_at->format('H:i'),
                '24h' => $log->created_at->format('Y-m-d H:00'),
                default => $log->created_at->format('Y-m-d'),
            };

            if (! isset($buckets[$key])) {
                $buckets[$key] = ['bucket' => $key, 'total' => 0, 'errors' => 0];
            }

            $buckets[$key]['total']++;

            if ($log->status_code >= 400) {
                $buckets[$key]['errors']++;
            }
        }

        return array_values($buckets);
    }

    /**
     * @return array<int, array{method: string, path: string, error_count: int, last_status_code: int, last_error_at: string|null, last_error_message: string|null, last_log_id: int|null}>
     */
    public function getTopFailingEndpoints(): array
    {
        $cutoff = $this->getHealthCutoff();

        return $this->getApp()->apiRequestLogs()
            ->where('created_at', '>=', $cutoff)
            ->where('status_code', '>=', 400)
            ->selectRaw('method, path, count(*) as error_count, max(status_code) as last_status_code, max(created_at) as last_error_at, max(error_message) as last_error_message, max(id) as last_log_id')
            ->groupBy('method', 'path')
            ->orderByDesc('error_count')
            ->limit(10)
            ->get()
            ->map(fn ($row) => [
                'method' => $row->method,
                'path' => $row->path,
                'error_count' => (int) $row->error_count,
                'last_status_code' => (int) $row->last_status_code,
                'last_error_at' => $row->last_error_at,
                'last_error_message' => $row->last_error_message ? Str::limit($row->last_error_message, 80) : null,
                'last_log_id' => $row->last_log_id ? (int) $row->last_log_id : null,
            ])
            ->all();
    }

    /**
     * @return array<int, array{method: string, path: string, avg_duration_ms: int, max_duration_ms: int, request_count: int, latest_at: string|null, last_log_id: int|null}>
     */
    public function getSlowestEndpoints(): array
    {
        $cutoff = $this->getHealthCutoff();

        return $this->getApp()->apiRequestLogs()
            ->where('created_at', '>=', $cutoff)
            ->whereNotNull('duration_ms')
            ->selectRaw('method, path, avg(duration_ms) as avg_duration_ms, max(duration_ms) as max_duration_ms, count(*) as request_count, max(created_at) as latest_at, max(id) as last_log_id')
            ->groupBy('method', 'path')
            ->orderByDesc('avg_duration_ms')
            ->limit(10)
            ->get()
            ->map(fn ($row) => [
                'method' => $row->method,
                'path' => $row->path,
                'avg_duration_ms' => (int) round((float) $row->avg_duration_ms),
                'max_duration_ms' => (int) $row->max_duration_ms,
                'request_count' => (int) $row->request_count,
                'latest_at' => $row->latest_at,
                'last_log_id' => $row->last_log_id ? (int) $row->last_log_id : null,
            ])
            ->all();
    }

    /**
     * @return Collection<int, ApiRequestLog>
     */
    public function getRecentCriticalErrors(): Collection
    {
        $cutoff = $this->getHealthCutoff();

        return $this->getApp()->apiRequestLogs()
            ->where('created_at', '>=', $cutoff)
            ->where(function ($query) {
                $query->where('status_code', '>=', 500)
                    ->orWhereNotNull('error_message');
            })
            ->orderByDesc('created_at')
            ->limit(10)
            ->get();
    }

    public function getHealthRecommendation(): string
    {
        $state = $this->getHealthState();
        $metrics = $this->getHealthMetrics();

        return match ($state) {
            'no_traffic' => 'Send a test request using the API Test Console to start recording traffic.',
            'critical' => $metrics['server_errors'] > 0
                ? 'High server error rate detected. Inspect recent critical errors in API Logs below.'
                : (($metrics['avg_duration_ms'] ?? 0) > 2500
                    ? 'API responses are very slow. Review slowest endpoints and payload sizes.'
                    : 'High error rate detected. Review validation errors, auth tokens, and endpoint payloads.'),
            'warning' => $metrics['server_errors'] > 0
                ? 'One or more server errors detected. Check critical errors below and review server logs.'
                : (($metrics['avg_duration_ms'] ?? 0) >= 1000
                    ? 'Response times are elevated. Review slowest endpoints and payload sizes.'
                    : 'Elevated error rate detected. Review validation errors, auth tokens, and endpoint payloads.'),
            default => 'API is healthy. Continue monitoring requests and errors.',
        };
    }

    /**
     * @return array<int, string>
     */
    public function getVisitorManagementHealthGuidance(): array
    {
        return [
            'High 4xx errors on the visits endpoint may mean required fields are missing.',
            '401/403 errors may mean the receptionist app token or App Access is misconfigured.',
            '422 errors may mean visitor payload validation failed — check required fields.',
            'Slow media endpoints may indicate large consent or photo uploads.',
            'Device check-in failures may mean the kiosk token or device status is invalid.',
        ];
    }

    // ─── Health Alerts panel ──────────────────────────────────────────────────

    /** @return Collection<int, AppHealthAlert> */
    public function getOpenAlerts(): Collection
    {
        return $this->getApp()->appHealthAlerts()
            ->where('status', 'open')
            ->orderByDesc('triggered_at')
            ->limit(10)
            ->get();
    }

    public function getOpenAlertsCount(): int
    {
        return $this->getApp()->appHealthAlerts()
            ->where('status', 'open')
            ->count();
    }

    public function getOpenCriticalAlertsCount(): int
    {
        return $this->getApp()->appHealthAlerts()
            ->where('status', 'open')
            ->where('level', 'critical')
            ->count();
    }

    public function getOpenWarningAlertsCount(): int
    {
        return $this->getApp()->appHealthAlerts()
            ->where('status', 'open')
            ->where('level', 'warning')
            ->count();
    }

    public function getLatestOpenAlert(): ?AppHealthAlert
    {
        return $this->getApp()->appHealthAlerts()
            ->where('status', 'open')
            ->orderByDesc('triggered_at')
            ->first();
    }

    public function acknowledgeAlert(int $alertId): void
    {
        $alert = AppHealthAlert::where('studio_app_id', $this->getApp()->id)->findOrFail($alertId);
        /** @var User $user */
        $user = auth()->user();
        $alert->acknowledge($user);
    }

    public function resolveAlert(int $alertId): void
    {
        $alert = AppHealthAlert::where('studio_app_id', $this->getApp()->id)->findOrFail($alertId);
        /** @var User $user */
        $user = auth()->user();
        $alert->resolve($user);
    }

    public function getHealthAlertsResourceUrl(): string
    {
        return AppHealthAlertResource::getUrl('index');
    }

    // ─── Threshold summary ────────────────────────────────────────────────────

    /** @return array<string, mixed> */
    public function getThresholdSummary(): array
    {
        $thresholds = AppHealthThresholds::for($this->getApp());

        return $thresholds->toArray();
    }

    public function getAlertsEnabled(): bool
    {
        return AppHealthThresholds::for($this->getApp())->alertsEnabled();
    }

    // ─── Alert notification panel ─────────────────────────────────────────────

    /** @return array<string, mixed> */
    public function getNotificationSettings(): array
    {
        return AppHealthNotificationSettings::for($this->getApp())->toSafeArray();
    }

    /** @return Collection<int, AppHealthAlertNotification> */
    public function getRecentAlertNotifications(): Collection
    {
        return $this->getApp()->appHealthAlertNotifications()
            ->with('appHealthAlert')
            ->orderByDesc('created_at')
            ->limit(8)
            ->get();
    }

    public function getLatestDigestNotification(): ?AppHealthAlertNotification
    {
        return $this->getApp()->appHealthAlertNotifications()
            ->where('channel', 'email')
            ->whereRaw("JSON_EXTRACT(payload, '$.notification_type') = 'digest'")
            ->where('status', 'sent')
            ->orderByDesc('sent_at')
            ->first();
    }

    public function getLatestWebhookNotification(): ?AppHealthAlertNotification
    {
        return $this->getApp()->appHealthAlertNotifications()
            ->where('channel', 'webhook')
            ->orderByDesc('created_at')
            ->first();
    }

    /** @return Collection<int, AppHealthAlertNotification> */
    public function getRecentFailedNotifications(): Collection
    {
        return $this->getApp()->appHealthAlertNotifications()
            ->where('status', 'failed')
            ->orderByDesc('failed_at')
            ->limit(5)
            ->get();
    }

    public function getAlertNotificationsResourceUrl(): string
    {
        return AppHealthAlertNotificationResource::getUrl('index');
    }

    // ─── Visitor Management alert guidance ───────────────────────────────────

    /**
     * @return array<int, string>
     */
    public function getVisitorManagementAlertGuidance(): array
    {
        return [
            'High 422 errors on visitors/visits endpoints may mean required fields or enum options are wrong.',
            '401/403 spikes may mean the receptionist token or App Access is misconfigured.',
            '5xx errors on media endpoints may mean upload or storage issues.',
            'Slow media endpoints may mean large consent PDFs or badge photos.',
            'Device check-in failures may mean the kiosk token or device status is invalid.',
        ];
    }
}
