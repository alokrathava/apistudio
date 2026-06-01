<?php

namespace App\Filament\Pages;

use App\Enums\AppUserMembershipStatus;
use App\Enums\AppUserRole;
use App\Enums\DynamicFieldType;
use App\Enums\StudioAppStatus;
use App\Filament\Resources\StudioApps\StudioAppResource;
use App\Models\AppKey;
use App\Models\AppModule;
use App\Models\AppSetting;
use App\Models\AppUserMembership;
use App\Models\ClientAccount;
use App\Models\DynamicEntity;
use App\Models\DynamicField;
use App\Models\FeatureFlag;
use App\Models\StudioApp;
use App\Models\User;
use Filament\Forms\Components\Checkbox;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TagsInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Components\Wizard;
use Filament\Schemas\Components\Wizard\Step;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\HtmlString;
use Illuminate\Support\Str;

class CreateApiWizard extends Page
{
    protected static ?string $navigationLabel = 'Create API App';

    protected static string|\UnitEnum|null $navigationGroup = 'API Apps';

    protected static string|\BackedEnum|null $navigationIcon = Heroicon::OutlinedRocketLaunch;

    protected static ?int $navigationSort = 0;

    protected string $view = 'filament.pages.create-api-wizard';

    protected static ?string $slug = 'create-api';

    public ?array $data = [];

    public function mount(): void
    {
        $this->form->fill([
            'template' => 'blank',
            'features' => ['auth', 'settings', 'feature_flags', 'dynamic_api', 'observability'],
            'create_api_key' => false,
            'api_key_abilities' => [],
            'create_app_access' => false,
            'app_access_role' => AppUserRole::Developer->value,
            'starter_settings_keys' => [],
            'starter_flags_keys' => [],
            'create_data_model' => false,
            'entity_is_public' => false,
            'entity_allow_create' => true,
            'entity_allow_read' => true,
            'entity_allow_update' => true,
            'entity_allow_delete' => true,
            'fields' => [],
        ]);
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->statePath('data')
            ->components([
                Wizard::make([
                    $this->stepIdentity(),
                    $this->stepFeatures(),
                    $this->stepApiKey(),
                    $this->stepAppAccess(),
                    $this->stepStarterConfig(),
                    $this->stepDataModel(),
                    $this->stepFields(),
                    $this->stepEndpointPreview(),
                    $this->stepReview(),
                ])
                    ->submitAction(new HtmlString(Blade::render(<<<'BLADE'
                        <x-filament::button
                            type="button"
                            wire:click="create"
                            size="sm"
                            icon="heroicon-o-rocket-launch"
                        >
                            Create API App
                        </x-filament::button>
                    BLADE)))
                    ->persistStepInQueryString('wizard-step'),
            ]);
    }

    // ─── Step 1: App Identity ─────────────────────────────────────────────────

    protected function stepIdentity(): Step
    {
        return Step::make('API App Identity')
            ->description('Name and identify your new API')
            ->icon(Heroicon::OutlinedBuildingOffice2)
            ->schema([
                Section::make('Choose a Template')
                    ->description('Start from a blank API or use the Visitor Management SaaS template for a quick head-start.')
                    ->schema([
                        Select::make('template')
                            ->label('Template')
                            ->options([
                                'blank' => 'Blank API App',
                                'visitor_management' => 'Visitor Management SaaS',
                            ])
                            ->default('blank')
                            ->live()
                            ->afterStateUpdated(function (string $state, Set $set) {
                                if ($state === 'visitor_management') {
                                    $set('features', ['auth', 'settings', 'feature_flags', 'media', 'devices', 'dynamic_api', 'observability']);
                                    $set('starter_settings_keys', ['support_email', 'privacy_policy_url', 'default_retention_days', 'consent_required', 'host_notification_enabled']);
                                    $set('starter_flags_keys', ['qr_pre_registration', 'host_notifications', 'visitor_badges', 'consent_capture', 'offline_checkin_queue', 'visitor_exports']);
                                } else {
                                    $set('features', ['auth', 'settings', 'feature_flags', 'dynamic_api', 'observability']);
                                    $set('starter_settings_keys', []);
                                    $set('starter_flags_keys', []);
                                }
                            })
                            ->required(),

                        Placeholder::make('template_hint')
                            ->label('')
                            ->content(fn (Get $get): HtmlString => new HtmlString(match ($get('template')) {
                                'visitor_management' => '<p class="text-sm text-amber-700 dark:text-amber-300">The Visitor Management template pre-selects all features and suggests settings, flags, and a data model for a visitor check-in system.</p>',
                                default => '<p class="text-sm text-gray-500 dark:text-gray-400">A blank API App gives you full control. Enable the features you need in the next step.</p>',
                            })),
                    ]),

                Section::make('App Details')
                    ->columns(2)
                    ->schema([
                        TextInput::make('name')
                            ->label('API App Name')
                            ->placeholder('e.g. Visitor Management SaaS')
                            ->required()
                            ->maxLength(255)
                            ->live(debounce: 400)
                            ->afterStateUpdated(function (string $state, Set $set, Get $get) {
                                $slug = Str::slug($state);
                                $set('slug', $slug);
                                $set('api_namespace', $slug);
                            }),

                        TextInput::make('slug')
                            ->label('Slug')
                            ->required()
                            ->maxLength(100)
                            ->rules(['alpha_dash'])
                            ->unique(StudioApp::class, 'slug', ignoreRecord: false)
                            ->live(debounce: 400)
                            ->afterStateUpdated(fn (string $state, Set $set) => $set('api_namespace', $state))
                            ->helperText('Auto-generated from the name. Must be unique.'),

                        TextInput::make('api_namespace')
                            ->label('API Namespace')
                            ->required()
                            ->maxLength(100)
                            ->rules(['alpha_dash'])
                            ->unique(StudioApp::class, 'api_namespace', ignoreRecord: false)
                            ->live(debounce: 400)
                            ->helperText('Your base URL: /api/{namespace}. Auto-generated, but editable.'),

                        Select::make('client_account_id')
                            ->label('Organisation / Client (optional)')
                            ->options(ClientAccount::query()->orderBy('name')->pluck('name', 'id'))
                            ->searchable()
                            ->nullable()
                            ->placeholder('None'),

                        Textarea::make('description')
                            ->label('Purpose / Description')
                            ->placeholder('What does this API do?')
                            ->rows(2)
                            ->columnSpanFull(),

                        Placeholder::make('base_url_preview')
                            ->label('Your base API URL will be:')
                            ->content(fn (Get $get): HtmlString => new HtmlString(
                                '<code class="rounded bg-gray-100 px-2 py-1 text-sm font-mono dark:bg-gray-800">'
                                    .'/api/'.($get('api_namespace') ?: '{namespace}')
                                    .'</code>'
                            ))
                            ->columnSpanFull(),
                    ]),
            ]);
    }

    // ─── Step 2: Choose Features ──────────────────────────────────────────────

    protected function stepFeatures(): Step
    {
        return Step::make('Features')
            ->description('Choose the capabilities your API needs')
            ->icon(Heroicon::OutlinedSquares2x2)
            ->schema([
                Section::make('Select Features')
                    ->description('Each feature adds a set of ready-made endpoints. You can enable or disable features later.')
                    ->schema([
                        CheckboxList::make('features')
                            ->label('')
                            ->options([
                                'auth' => 'Auth — User registration, login, logout and protected API calls',
                                'settings' => 'Settings — Key-value configuration accessible via /api/{app}/settings',
                                'feature_flags' => 'Feature Flags — Toggle features on/off via /api/{app}/feature-flags',
                                'media' => 'Media — File uploads and media collections',
                                'devices' => 'Devices — Register and manage devices or IoT endpoints',
                                'dynamic_api' => 'Dynamic API — Create Data Models and get instant CRUD endpoints',
                                'observability' => 'Observability — API request logging and health monitoring',
                            ])
                            ->descriptions([
                                'auth' => 'POST /api/{app}/auth/login, /register, /logout, /me',
                                'settings' => 'GET /api/{app}/settings',
                                'feature_flags' => 'GET /api/{app}/feature-flags',
                                'media' => 'POST /api/{app}/media, GET /api/{app}/media/{id}',
                                'devices' => 'POST /api/{app}/devices, GET /api/{app}/devices',
                                'dynamic_api' => 'GET/POST /api/{app}/entities/{model}, PATCH/DELETE /api/{app}/entities/{model}/{id}',
                                'observability' => 'Internal logging — visible in your workspace dashboard',
                            ])
                            ->columns(1)
                            ->gridDirection('row'),
                    ]),
            ]);
    }

    // ─── Step 3: First API Key ────────────────────────────────────────────────

    protected function stepApiKey(): Step
    {
        return Step::make('API Key')
            ->description('Create your first API key for server-to-server calls')
            ->icon(Heroicon::OutlinedKey)
            ->schema([
                Section::make('API Key')
                    ->description('An API Key lets your backend server call this API securely. The raw key is shown once after creation and never stored again.')
                    ->schema([
                        Toggle::make('create_api_key')
                            ->label('Create an API Key now')
                            ->default(false)
                            ->live(),

                        TextInput::make('api_key_name')
                            ->label('Key Name')
                            ->placeholder('e.g. Production Server, CI/CD Pipeline')
                            ->maxLength(255)
                            ->required(fn (Get $get): bool => $get('create_api_key') === true)
                            ->visible(fn (Get $get): bool => $get('create_api_key') === true),

                        TagsInput::make('api_key_abilities')
                            ->label('Abilities / Scopes (optional)')
                            ->placeholder('Add scope...')
                            ->helperText('e.g. read, write, admin. Leave blank for full access.')
                            ->visible(fn (Get $get): bool => $get('create_api_key') === true),

                        DateTimePicker::make('api_key_expires_at')
                            ->label('Expires At (optional)')
                            ->helperText('Leave blank for a non-expiring key.')
                            ->visible(fn (Get $get): bool => $get('create_api_key') === true),
                    ]),

                Section::make()
                    ->schema([
                        Placeholder::make('api_key_skip_note')
                            ->label('')
                            ->content(new HtmlString('<p class="text-sm text-gray-500 dark:text-gray-400">You can skip this step and create API Keys later under <strong>API Keys</strong> in the sidebar. The workspace readiness checklist will remind you if no key is present.</p>'))
                            ->visible(fn (Get $get): bool => $get('create_api_key') !== true),
                    ]),
            ]);
    }

    // ─── Step 4: App Access ───────────────────────────────────────────────────

    protected function stepAppAccess(): Step
    {
        return Step::make('App Access')
            ->description('Grant a user access to call protected API endpoints')
            ->icon(Heroicon::OutlinedUsers)
            ->schema([
                Section::make('App Access')
                    ->description('App Access controls who can authenticate and call protected endpoints for this API App. This is different from your Filament admin role.')
                    ->schema([
                        Toggle::make('create_app_access')
                            ->label('Add App Access now')
                            ->default(false)
                            ->live(),

                        Select::make('app_access_user_id')
                            ->label('User')
                            ->options(User::query()->pluck('name', 'id'))
                            ->searchable()
                            ->required(fn (Get $get): bool => $get('create_app_access') === true)
                            ->visible(fn (Get $get): bool => $get('create_app_access') === true),

                        Select::make('app_access_role')
                            ->label('Role')
                            ->options(collect(AppUserRole::cases())->mapWithKeys(fn ($r) => [$r->value => $r->getLabel()]))
                            ->default(AppUserRole::Developer->value)
                            ->required(fn (Get $get): bool => $get('create_app_access') === true)
                            ->visible(fn (Get $get): bool => $get('create_app_access') === true),
                    ]),

                Section::make()
                    ->schema([
                        Placeholder::make('app_access_skip_note')
                            ->label('')
                            ->content(new HtmlString('<p class="text-sm text-gray-500 dark:text-gray-400">You can add App Access later under <strong>App Access</strong> in the sidebar. Users must have App Access to authenticate against protected endpoints.</p>'))
                            ->visible(fn (Get $get): bool => $get('create_app_access') !== true),
                    ]),
            ]);
    }

    // ─── Step 5: Starter Config ───────────────────────────────────────────────

    protected function stepStarterConfig(): Step
    {
        return Step::make('Starter Config')
            ->description('Add initial settings and feature flags')
            ->icon(Heroicon::OutlinedCog6Tooth)
            ->schema([
                Section::make('Starter Settings')
                    ->description('These settings will be created with empty default values. You can edit their values later under Settings.')
                    ->visible(fn (Get $get): bool => in_array('settings', $get('features') ?? []))
                    ->schema([
                        CheckboxList::make('starter_settings_keys')
                            ->label('Suggested Settings')
                            ->options([
                                'support_email' => 'support_email — Contact email shown to API consumers',
                                'privacy_policy_url' => 'privacy_policy_url — Link to privacy policy',
                                'terms_url' => 'terms_url — Link to terms of service',
                                'default_retention_days' => 'default_retention_days — How long to keep data records',
                                'maintenance_message' => 'maintenance_message — Message shown during maintenance mode',
                                'consent_required' => 'consent_required — Whether consent capture is required',
                                'host_notification_enabled' => 'host_notification_enabled — Enable host notifications',
                            ])
                            ->columns(1)
                            ->gridDirection('row'),
                    ]),

                Section::make('Starter Feature Flags')
                    ->description('These flags will be created as disabled by default. Enable them under Feature Flags when ready.')
                    ->visible(fn (Get $get): bool => in_array('feature_flags', $get('features') ?? []))
                    ->schema([
                        CheckboxList::make('starter_flags_keys')
                            ->label('Suggested Feature Flags')
                            ->options([
                                'beta_enabled' => 'beta_enabled — Enable beta features for testers',
                                'new_dashboard' => 'new_dashboard — Toggle new dashboard UI',
                                'media_uploads_enabled' => 'media_uploads_enabled — Allow media file uploads',
                                'qr_pre_registration' => 'qr_pre_registration — QR code visitor pre-registration',
                                'host_notifications' => 'host_notifications — Notify hosts when visitors arrive',
                                'visitor_badges' => 'visitor_badges — Print visitor badge on check-in',
                                'consent_capture' => 'consent_capture — Capture visitor consent on arrival',
                                'offline_checkin_queue' => 'offline_checkin_queue — Queue check-ins when offline',
                                'visitor_exports' => 'visitor_exports — Allow exporting visitor data',
                            ])
                            ->columns(1)
                            ->gridDirection('row'),
                    ]),

                Section::make()
                    ->visible(fn (Get $get): bool => ! in_array('settings', $get('features') ?? []) && ! in_array('feature_flags', $get('features') ?? []))
                    ->schema([
                        Placeholder::make('starter_config_note')
                            ->label('')
                            ->content(new HtmlString('<p class="text-sm text-gray-500 dark:text-gray-400">Enable <strong>Settings</strong> or <strong>Feature Flags</strong> in the previous step to configure starter values here.</p>')),
                    ]),
            ]);
    }

    // ─── Step 6: First Data Model ─────────────────────────────────────────────

    protected function stepDataModel(): Step
    {
        return Step::make('Data Model')
            ->description('Create your first Data Model for instant CRUD endpoints')
            ->icon(Heroicon::OutlinedTableCells)
            ->schema([
                Section::make('Data Model')
                    ->visible(fn (Get $get): bool => in_array('dynamic_api', $get('features') ?? []))
                    ->description('A Data Model creates instant CRUD endpoints. Example: a "Visitors" model gives you GET/POST /api/{app}/entities/visitors.')
                    ->schema([
                        Toggle::make('create_data_model')
                            ->label('Create a Data Model now')
                            ->default(false)
                            ->live(),

                        TextInput::make('entity_name')
                            ->label('Data Model Name')
                            ->placeholder('e.g. Visitors, Orders, Products')
                            ->maxLength(100)
                            ->required(fn (Get $get): bool => $get('create_data_model') === true)
                            ->live(debounce: 400)
                            ->afterStateUpdated(fn (string $state, Set $set) => $set('entity_api_path', Str::slug($state)))
                            ->visible(fn (Get $get): bool => $get('create_data_model') === true),

                        TextInput::make('entity_api_path')
                            ->label('API Path')
                            ->prefix('/entities/')
                            ->placeholder('e.g. visitors')
                            ->maxLength(100)
                            ->rules(['alpha_dash'])
                            ->required(fn (Get $get): bool => $get('create_data_model') === true)
                            ->helperText('This becomes the endpoint path: /api/{namespace}/entities/{path}')
                            ->visible(fn (Get $get): bool => $get('create_data_model') === true),

                        Toggle::make('entity_is_public')
                            ->label('Public read access (no auth required)')
                            ->helperText('When off, all requests require a valid API Key. Keep off for sensitive data.')
                            ->default(false)
                            ->visible(fn (Get $get): bool => $get('create_data_model') === true),

                        Grid::make(4)
                            ->schema([
                                Checkbox::make('entity_allow_create')->label('Allow Create')->default(true),
                                Checkbox::make('entity_allow_read')->label('Allow Read')->default(true),
                                Checkbox::make('entity_allow_update')->label('Allow Update')->default(true),
                                Checkbox::make('entity_allow_delete')->label('Allow Delete')->default(true),
                            ])
                            ->visible(fn (Get $get): bool => $get('create_data_model') === true),
                    ]),

                Section::make()
                    ->visible(fn (Get $get): bool => ! in_array('dynamic_api', $get('features') ?? []))
                    ->schema([
                        Placeholder::make('dynamic_api_note')
                            ->label('')
                            ->content(new HtmlString('<p class="text-sm text-gray-500 dark:text-gray-400">Enable the <strong>Dynamic API</strong> feature in Step 2 to create Data Models.</p>')),
                    ]),
            ]);
    }

    // ─── Step 7: Add Fields ───────────────────────────────────────────────────

    protected function stepFields(): Step
    {
        return Step::make('Fields')
            ->description('Add fields to your Data Model')
            ->icon(Heroicon::OutlinedListBullet)
            ->schema([
                Section::make('Fields')
                    ->visible(fn (Get $get): bool => $get('create_data_model') === true)
                    ->description('Define the fields for your Data Model. You can add more fields later.')
                    ->schema([
                        Repeater::make('fields')
                            ->label('')
                            ->schema([
                                Grid::make(3)
                                    ->schema([
                                        TextInput::make('key')
                                            ->label('Field Key')
                                            ->placeholder('e.g. full_name')
                                            ->required()
                                            ->maxLength(100)
                                            ->rules(['alpha_dash']),

                                        TextInput::make('label')
                                            ->label('Display Label')
                                            ->placeholder('e.g. Full Name')
                                            ->required()
                                            ->maxLength(100),

                                        Select::make('type')
                                            ->label('Type')
                                            ->options([
                                                DynamicFieldType::String->value => 'Text',
                                                DynamicFieldType::Text->value => 'Long Text',
                                                DynamicFieldType::Integer->value => 'Number',
                                                DynamicFieldType::Float->value => 'Decimal',
                                                DynamicFieldType::Boolean->value => 'Yes/No',
                                                DynamicFieldType::Date->value => 'Date',
                                                DynamicFieldType::DateTime->value => 'Date & Time',
                                                DynamicFieldType::Email->value => 'Email',
                                                DynamicFieldType::Url->value => 'URL',
                                                DynamicFieldType::Enum->value => 'Dropdown (Options)',
                                                DynamicFieldType::Json->value => 'JSON',
                                                DynamicFieldType::Array->value => 'List',
                                                DynamicFieldType::MediaId->value => 'Media File ID',
                                            ])
                                            ->required()
                                            ->default(DynamicFieldType::String->value)
                                            ->live(),
                                    ]),

                                TagsInput::make('enum_options')
                                    ->label('Dropdown Options (comma-separated or press Enter)')
                                    ->placeholder('e.g. active, pending, archived')
                                    ->helperText('Enter each option and press Enter or comma.')
                                    ->visible(fn (Get $get): bool => $get('type') === DynamicFieldType::Enum->value),

                                Grid::make(4)
                                    ->schema([
                                        Toggle::make('is_required')->label('Required')->default(false),
                                        Toggle::make('is_unique')->label('Unique')->default(false),
                                        Toggle::make('is_searchable')->label('Searchable')->default(false),
                                        Toggle::make('is_filterable')->label('Filterable')->default(false),
                                    ]),
                            ])
                            ->addActionLabel('Add Field')
                            ->reorderable()
                            ->collapsible()
                            ->cloneable()
                            ->itemLabel(fn (array $state): ?string => ($state['label'] ?? null) ? ($state['label'].' ('.$state['key'].')') : null),
                    ]),

                Section::make()
                    ->visible(fn (Get $get): bool => $get('create_data_model') !== true)
                    ->schema([
                        Placeholder::make('fields_skip_note')
                            ->label('')
                            ->content(new HtmlString('<p class="text-sm text-gray-500 dark:text-gray-400">Enable <strong>Create a Data Model</strong> in the previous step to add fields here.</p>')),
                    ]),
            ]);
    }

    // ─── Step 8: Endpoint Preview ─────────────────────────────────────────────

    protected function stepEndpointPreview(): Step
    {
        return Step::make('Endpoint Preview')
            ->description('See the endpoints your API will have')
            ->icon(Heroicon::OutlinedEye)
            ->schema([
                Placeholder::make('endpoint_preview_content')
                    ->label('')
                    ->content(fn (Get $get): HtmlString => $this->buildEndpointPreviewHtml($get)),
            ]);
    }

    protected function buildEndpointPreviewHtml(Get $get): HtmlString
    {
        $ns = htmlspecialchars($get('api_namespace') ?: '{namespace}');
        $features = $get('features') ?? [];
        $hasModel = $get('create_data_model') === true;
        $modelPath = htmlspecialchars($get('entity_api_path') ?: '{model}');
        $modelName = htmlspecialchars($get('entity_name') ?: 'Data Model');
        $isPublic = $get('entity_is_public') === true;

        $rows = [];

        if (in_array('auth', $features)) {
            $rows[] = ['POST', "/api/{$ns}/auth/register", 'Register a new user'];
            $rows[] = ['POST', "/api/{$ns}/auth/login", 'Login and get an auth token'];
            $rows[] = ['POST', "/api/{$ns}/auth/logout", 'Logout (invalidate token)'];
            $rows[] = ['GET', "/api/{$ns}/auth/me", 'Get the authenticated user'];
        }

        if (in_array('settings', $features)) {
            $rows[] = ['GET', "/api/{$ns}/settings", 'List all public settings'];
        }

        if (in_array('feature_flags', $features)) {
            $rows[] = ['GET', "/api/{$ns}/feature-flags", 'List all active feature flags'];
        }

        if (in_array('media', $features)) {
            $rows[] = ['POST', "/api/{$ns}/media", 'Upload a file'];
            $rows[] = ['GET', "/api/{$ns}/media/{id}", 'Get file metadata'];
        }

        if (in_array('devices', $features)) {
            $rows[] = ['POST', "/api/{$ns}/devices", 'Register a device'];
            $rows[] = ['GET', "/api/{$ns}/devices", 'List devices'];
        }

        if ($hasModel && in_array('dynamic_api', $features)) {
            $authNote = $isPublic ? '(public)' : '(auth required)';
            $rows[] = ['GET', "/api/{$ns}/entities/{$modelPath}", "List {$modelName} records {$authNote}"];
            $rows[] = ['POST', "/api/{$ns}/entities/{$modelPath}", "Create a {$modelName} record"];
            $rows[] = ['GET', "/api/{$ns}/entities/{$modelPath}/{id}", "Get a {$modelName} record"];
            $rows[] = ['PATCH', "/api/{$ns}/entities/{$modelPath}/{id}", "Update a {$modelName} record"];
            $rows[] = ['DELETE', "/api/{$ns}/entities/{$modelPath}/{id}", "Delete a {$modelName} record"];
        } elseif (in_array('dynamic_api', $features)) {
            $rows[] = ['GET', "/api/{$ns}/entities/{model}", 'List records (after creating a Data Model)'];
            $rows[] = ['POST', "/api/{$ns}/entities/{model}", 'Create a record'];
        }

        if (empty($rows)) {
            return new HtmlString('<p class="text-sm text-gray-500">No features selected. Go back to Step 2 to choose features.</p>');
        }

        $methodColors = [
            'GET' => 'text-green-700 dark:text-green-400 bg-green-50 dark:bg-green-900/20',
            'POST' => 'text-blue-700 dark:text-blue-400 bg-blue-50 dark:bg-blue-900/20',
            'PATCH' => 'text-amber-700 dark:text-amber-400 bg-amber-50 dark:bg-amber-900/20',
            'DELETE' => 'text-red-700 dark:text-red-400 bg-red-50 dark:bg-red-900/20',
            'PUT' => 'text-purple-700 dark:text-purple-400 bg-purple-50 dark:bg-purple-900/20',
        ];

        $html = '<div class="space-y-2">';
        foreach ($rows as [$method, $endpoint, $description]) {
            $color = $methodColors[$method] ?? 'text-gray-700 bg-gray-50';
            $html .= '<div class="flex items-start gap-3 rounded-lg border border-gray-100 bg-white p-3 dark:border-gray-700 dark:bg-gray-800">';
            $html .= "<span class=\"inline-flex shrink-0 items-center rounded px-2 py-0.5 text-xs font-bold {$color}\">{$method}</span>";
            $html .= "<div><code class=\"text-sm font-mono text-gray-800 dark:text-gray-200\">{$endpoint}</code><p class=\"mt-0.5 text-xs text-gray-500 dark:text-gray-400\">{$description}</p></div>";
            $html .= '</div>';
        }
        $html .= '</div>';

        return new HtmlString($html);
    }

    // ─── Step 9: Review & Create ──────────────────────────────────────────────

    protected function stepReview(): Step
    {
        return Step::make('Review & Create')
            ->description('Confirm everything looks right and create your API App')
            ->icon(Heroicon::OutlinedCheckCircle)
            ->schema([
                Placeholder::make('review_summary')
                    ->label('')
                    ->content(fn (Get $get): HtmlString => $this->buildReviewHtml($get)),
            ]);
    }

    protected function buildReviewHtml(Get $get): HtmlString
    {
        $ns = htmlspecialchars($get('api_namespace') ?: '—');
        $name = htmlspecialchars($get('name') ?: '—');
        $features = $get('features') ?? [];
        $featureLabels = [
            'auth' => 'Auth', 'settings' => 'Settings', 'feature_flags' => 'Feature Flags',
            'media' => 'Media', 'devices' => 'Devices', 'dynamic_api' => 'Dynamic API', 'observability' => 'Observability',
        ];

        $rows = [
            ['API App Name', $name],
            ['API Namespace', "/api/{$ns}"],
            ['Template', $get('template') === 'visitor_management' ? 'Visitor Management SaaS' : 'Blank API App'],
            ['Features', implode(', ', array_map(fn ($f) => $featureLabels[$f] ?? $f, $features)) ?: 'None'],
            ['API Key', $get('create_api_key') ? ('Will create: '.htmlspecialchars($get('api_key_name') ?: '—')) : 'Skipped'],
            ['App Access', $get('create_app_access') ? 'Will add a user' : 'Skipped'],
            ['Starter Settings', implode(', ', $get('starter_settings_keys') ?? []) ?: 'None'],
            ['Starter Flags', implode(', ', $get('starter_flags_keys') ?? []) ?: 'None'],
            ['Data Model', $get('create_data_model') ? htmlspecialchars($get('entity_name') ?: '—') : 'Skipped'],
            ['Fields', $get('create_data_model') ? count($get('fields') ?? []).' field(s)' : '—'],
        ];

        $html = '<div class="space-y-3">';
        $html .= '<p class="text-sm font-medium text-gray-700 dark:text-gray-300">Review your API App before creation. Once you click <strong>Create API App</strong>, everything will be created in one transaction.</p>';
        $html .= '<div class="overflow-hidden rounded-lg border border-gray-200 dark:border-gray-700">';
        $html .= '<table class="w-full text-sm">';
        foreach ($rows as [$label, $value]) {
            $html .= '<tr class="border-b border-gray-100 dark:border-gray-700 last:border-0">';
            $html .= "<td class=\"px-4 py-2 font-medium text-gray-600 dark:text-gray-400 w-1/3\">{$label}</td>";
            $html .= "<td class=\"px-4 py-2 text-gray-900 dark:text-white\">{$value}</td>";
            $html .= '</tr>';
        }
        $html .= '</table></div>';

        if ($get('create_api_key')) {
            $html .= '<div class="rounded-lg border border-amber-200 bg-amber-50 p-3 dark:border-amber-700 dark:bg-amber-900/20">';
            $html .= '<p class="text-sm font-medium text-amber-800 dark:text-amber-200">⚠ The raw API key will be shown once in a notification after creation. Copy it immediately — it cannot be recovered.</p>';
            $html .= '</div>';
        }

        $html .= '</div>';

        return new HtmlString($html);
    }

    // ─── Create Action ────────────────────────────────────────────────────────

    public function create(): void
    {
        $data = $this->form->getState();

        $rawKey = null;
        $appId = null;

        DB::transaction(function () use ($data, &$rawKey, &$appId) {
            // 1. Create the StudioApp
            $app = StudioApp::create([
                'name' => $data['name'],
                'slug' => $data['slug'],
                'api_namespace' => $data['api_namespace'],
                'description' => $data['description'] ?? null,
                'client_account_id' => $data['client_account_id'] ?? null,
                'status' => StudioAppStatus::Active,
                'is_enabled' => true,
            ]);

            $appId = $app->id;

            // 2. Create AppModules
            $moduleDefinitions = [
                'auth' => ['name' => 'Auth', 'description' => 'User registration, login, and protected API access'],
                'settings' => ['name' => 'Settings', 'description' => 'Key-value configuration'],
                'feature_flags' => ['name' => 'Feature Flags', 'description' => 'Toggle features on/off'],
                'media' => ['name' => 'Media', 'description' => 'File uploads and media management'],
                'devices' => ['name' => 'Devices', 'description' => 'Device registration and management'],
                'dynamic_api' => ['name' => 'Dynamic API', 'description' => 'Data Models with instant CRUD endpoints'],
                'observability' => ['name' => 'Observability', 'description' => 'API request logging and health monitoring'],
            ];

            foreach ($data['features'] ?? [] as $featureKey) {
                $def = $moduleDefinitions[$featureKey] ?? ['name' => $featureKey, 'description' => ''];
                AppModule::create([
                    'studio_app_id' => $app->id,
                    'module_key' => $featureKey,
                    'name' => $def['name'],
                    'description' => $def['description'],
                    'is_enabled' => true,
                ]);
            }

            // 3. Create API Key if requested
            if (! empty($data['create_api_key']) && ! empty($data['api_key_name'])) {
                $keyData = AppKey::generateKey();
                $rawKey = $keyData['rawKey'];

                AppKey::create([
                    'studio_app_id' => $app->id,
                    'name' => $data['api_key_name'],
                    'key_prefix' => $keyData['prefix'],
                    'key_hash' => $keyData['hash'],
                    'abilities' => $data['api_key_abilities'] ?? [],
                    'expires_at' => $data['api_key_expires_at'] ?? null,
                ]);
            }

            // 4. Create App Access if requested
            if (! empty($data['create_app_access']) && ! empty($data['app_access_user_id'])) {
                AppUserMembership::create([
                    'studio_app_id' => $app->id,
                    'user_id' => $data['app_access_user_id'],
                    'role' => $data['app_access_role'] ?? AppUserRole::Developer->value,
                    'status' => AppUserMembershipStatus::Active,
                    'joined_at' => now(),
                ]);
            }

            // 5. Create starter settings
            $settingDefinitions = [
                'support_email' => ['label' => 'Support Email', 'type' => 'email', 'group' => 'contact'],
                'privacy_policy_url' => ['label' => 'Privacy Policy URL', 'type' => 'url', 'group' => 'legal'],
                'terms_url' => ['label' => 'Terms of Service URL', 'type' => 'url', 'group' => 'legal'],
                'default_retention_days' => ['label' => 'Default Retention Days', 'type' => 'integer', 'group' => 'data'],
                'maintenance_message' => ['label' => 'Maintenance Message', 'type' => 'string', 'group' => 'status'],
                'consent_required' => ['label' => 'Consent Required', 'type' => 'boolean', 'group' => 'privacy'],
                'host_notification_enabled' => ['label' => 'Host Notification Enabled', 'type' => 'boolean', 'group' => 'notifications'],
            ];

            foreach ($data['starter_settings_keys'] ?? [] as $i => $key) {
                $def = $settingDefinitions[$key] ?? ['label' => $key, 'type' => 'string', 'group' => 'general'];
                AppSetting::create([
                    'studio_app_id' => $app->id,
                    'key' => $key,
                    'label' => $def['label'],
                    'type' => $def['type'],
                    'group' => $def['group'],
                    'value' => ['value' => null],
                    'is_public' => true,
                    'sort_order' => $i,
                ]);
            }

            // 6. Create starter feature flags
            $flagDefinitions = [
                'beta_enabled' => 'Beta Enabled',
                'new_dashboard' => 'New Dashboard',
                'media_uploads_enabled' => 'Media Uploads Enabled',
                'qr_pre_registration' => 'QR Pre-Registration',
                'host_notifications' => 'Host Notifications',
                'visitor_badges' => 'Visitor Badges',
                'consent_capture' => 'Consent Capture',
                'offline_checkin_queue' => 'Offline Check-in Queue',
                'visitor_exports' => 'Visitor Exports',
            ];

            foreach ($data['starter_flags_keys'] ?? [] as $key) {
                FeatureFlag::create([
                    'studio_app_id' => $app->id,
                    'key' => $key,
                    'name' => $flagDefinitions[$key] ?? $key,
                    'is_enabled' => false,
                    'is_public' => true,
                ]);
            }

            // 7. Create DynamicEntity and fields
            if (! empty($data['create_data_model']) && ! empty($data['entity_name'])) {
                $entity = DynamicEntity::create([
                    'studio_app_id' => $app->id,
                    'name' => $data['entity_name'],
                    'slug' => Str::slug($data['entity_name']),
                    'api_path' => $data['entity_api_path'],
                    'is_enabled' => true,
                    'is_public' => ! empty($data['entity_is_public']),
                    'allow_create' => ! empty($data['entity_allow_create']),
                    'allow_read' => ! empty($data['entity_allow_read']),
                    'allow_update' => ! empty($data['entity_allow_update']),
                    'allow_delete' => ! empty($data['entity_allow_delete']),
                ]);

                foreach ($data['fields'] ?? [] as $i => $fieldData) {
                    $options = null;
                    if (($fieldData['type'] ?? '') === DynamicFieldType::Enum->value && ! empty($fieldData['enum_options'])) {
                        $options = array_values((array) $fieldData['enum_options']);
                    }

                    DynamicField::create([
                        'dynamic_entity_id' => $entity->id,
                        'key' => $fieldData['key'],
                        'label' => $fieldData['label'],
                        'type' => $fieldData['type'] ?? DynamicFieldType::String->value,
                        'is_required' => ! empty($fieldData['is_required']),
                        'is_unique' => ! empty($fieldData['is_unique']),
                        'is_searchable' => ! empty($fieldData['is_searchable']),
                        'is_filterable' => ! empty($fieldData['is_filterable']),
                        'options' => $options,
                        'sort_order' => $i,
                    ]);
                }
            }
        });

        // Show the raw key in a persistent notification
        if ($rawKey !== null) {
            Notification::make()
                ->title('API Key created — copy it now!')
                ->body("Raw key: {$rawKey}\n\nThis key will not be shown again. Copy it before leaving this page.")
                ->warning()
                ->persistent()
                ->send();
        }

        Notification::make()
            ->title('API App created successfully!')
            ->body('Your API App is ready. Start testing from the workspace.')
            ->success()
            ->send();

        $this->redirect(
            StudioAppResource::getUrl('workspace', ['record' => $appId]).'?created=1'
        );
    }
}
