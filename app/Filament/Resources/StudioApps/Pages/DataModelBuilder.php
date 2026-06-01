<?php

namespace App\Filament\Resources\StudioApps\Pages;

use App\Enums\DynamicFieldType;
use App\Filament\Resources\StudioApps\StudioAppResource;
use App\Models\DynamicEntity;
use App\Models\DynamicField;
use App\Models\StudioApp;
use Filament\Actions\Action;
use Filament\Forms\Components\Checkbox;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TagsInput;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\Concerns\InteractsWithRecord;
use Filament\Resources\Pages\Page;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\HtmlString;
use Illuminate\Support\Str;

class DataModelBuilder extends Page
{
    use InteractsWithRecord;

    protected static string $resource = StudioAppResource::class;

    protected string $view = 'filament.resources.studio-apps.pages.data-model-builder';

    public ?array $data = [];

    public function mount(string|int $record): void
    {
        $this->record = StudioApp::withTrashed()->findOrFail($record);
        $this->authorizeAccess();

        $this->form->fill([
            'is_public' => false,
            'allow_create' => true,
            'allow_read' => true,
            'allow_update' => true,
            'allow_delete' => true,
            'fields' => [],
        ]);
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
        return $this->getApp()->name.' — Create Data Model';
    }

    public function form(Schema $schema): Schema
    {
        $app = $this->getApp();
        $ns = $app->api_namespace;

        return $schema
            ->statePath('data')
            ->components([
                Section::make('Data Model Details')
                    ->description("Create a new Data Model for {$app->name}. Endpoints will be available at /api/{$ns}/entities/{path}.")
                    ->columns(2)
                    ->schema([
                        TextInput::make('name')
                            ->label('Data Model Name')
                            ->placeholder('e.g. Visitors, Orders, Products')
                            ->required()
                            ->maxLength(100)
                            ->live(debounce: 400)
                            ->afterStateUpdated(fn (string $state, Set $set) => $set('api_path', Str::slug($state))),

                        TextInput::make('api_path')
                            ->label('API Path')
                            ->prefix('/entities/')
                            ->placeholder('e.g. visitors')
                            ->maxLength(100)
                            ->rules(['alpha_dash'])
                            ->required()
                            ->helperText("Endpoint: /api/{$ns}/entities/{path}"),

                        Toggle::make('is_public')
                            ->label('Public read access (no auth required)')
                            ->helperText('When off, all requests require a valid API Key.')
                            ->default(false),

                        Placeholder::make('endpoint_preview')
                            ->label('Endpoint Preview')
                            ->content(fn (Get $get): HtmlString => $this->buildEndpointPreview($ns, $get('api_path') ?: '{path}')),

                        Grid::make(4)
                            ->schema([
                                Checkbox::make('allow_create')->label('Allow Create')->default(true),
                                Checkbox::make('allow_read')->label('Allow Read')->default(true),
                                Checkbox::make('allow_update')->label('Allow Update')->default(true),
                                Checkbox::make('allow_delete')->label('Allow Delete')->default(true),
                            ])
                            ->columnSpanFull(),
                    ]),

                Section::make('Fields')
                    ->description('Add fields to your Data Model. You can add more fields later from the Data Models resource.')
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
                                    ->label('Dropdown Options (press Enter to add)')
                                    ->placeholder('e.g. active, pending, archived')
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
            ]);
    }

    protected function buildEndpointPreview(string $ns, string $path): HtmlString
    {
        $path = htmlspecialchars($path);
        $ns = htmlspecialchars($ns);

        $endpoints = [
            ['GET', "GET /api/{$ns}/entities/{$path}"],
            ['POST', "POST /api/{$ns}/entities/{$path}"],
            ['GET', "GET /api/{$ns}/entities/{$path}/{id}"],
            ['PATCH', "PATCH /api/{$ns}/entities/{$path}/{id}"],
            ['DELETE', "DELETE /api/{$ns}/entities/{$path}/{id}"],
        ];

        $colors = [
            'GET' => 'text-green-700 dark:text-green-400',
            'POST' => 'text-blue-700 dark:text-blue-400',
            'PATCH' => 'text-amber-700 dark:text-amber-400',
            'DELETE' => 'text-red-700 dark:text-red-400',
        ];

        $html = '<ul class="space-y-1 font-mono text-sm">';
        foreach ($endpoints as [$method, $endpoint]) {
            $color = $colors[$method] ?? 'text-gray-700';
            $html .= "<li class=\"{$color}\">{$endpoint}</li>";
        }
        $html .= '</ul>';

        return new HtmlString($html);
    }

    protected function getFormActions(): array
    {
        return [
            Action::make('save')
                ->label('Create Data Model')
                ->icon(Heroicon::OutlinedTableCells)
                ->action('save'),

            Action::make('cancel')
                ->label('Cancel')
                ->color('gray')
                ->url(StudioAppResource::getUrl('workspace', ['record' => $this->getApp()])),
        ];
    }

    public function save(): void
    {
        $data = $this->form->getState();
        $app = $this->getApp();

        DB::transaction(function () use ($data, $app) {
            $entity = DynamicEntity::create([
                'studio_app_id' => $app->id,
                'name' => $data['name'],
                'slug' => Str::slug($data['name']),
                'api_path' => $data['api_path'],
                'is_enabled' => true,
                'is_public' => ! empty($data['is_public']),
                'allow_create' => ! empty($data['allow_create']),
                'allow_read' => ! empty($data['allow_read']),
                'allow_update' => ! empty($data['allow_update']),
                'allow_delete' => ! empty($data['allow_delete']),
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
        });

        Notification::make()
            ->title('Data Model created!')
            ->body("'{$data['name']}' is ready. View docs and test it from the workspace.")
            ->success()
            ->send();

        $this->redirect(StudioAppResource::getUrl('workspace', ['record' => $app]));
    }
}
