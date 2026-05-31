<?php

namespace App\Filament\Resources\AppModules\Schemas;

use Filament\Forms\Components\KeyValue;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class AppModuleForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make()
                    ->columns(2)
                    ->schema([
                        Select::make('studio_app_id')
                            ->label('API App')
                            ->relationship('studioApp', 'name')
                            ->searchable()
                            ->preload()
                            ->required(),

                        Select::make('module_key')
                            ->label('Feature')
                            ->options([
                                'auth' => 'Auth — register/login/logout/me endpoints',
                                'settings' => 'Settings — public settings API',
                                'feature_flags' => 'Feature Flags — feature flag API',
                                'media' => 'Media — file upload and media endpoints',
                                'devices' => 'Devices — device registration and check-in',
                                'dynamic_api' => 'Dynamic API — generated CRUD APIs for Data Models',
                                'observability' => 'Observability — request logging and diagnostics',
                            ])
                            ->required()
                            ->searchable()
                            ->helperText('Each feature enables a specific set of API endpoints for this app.'),

                        TextInput::make('name')
                            ->required()
                            ->maxLength(255)
                            ->helperText('Human-readable name for this feature, e.g. Auth.'),

                        Toggle::make('is_enabled')
                            ->default(true)
                            ->helperText('Disable to turn off this feature without removing it.'),

                        Textarea::make('description')
                            ->nullable()
                            ->columnSpanFull(),
                    ]),

                Section::make('Settings')
                    ->collapsible()
                    ->collapsed()
                    ->schema([
                        KeyValue::make('settings')
                            ->nullable()
                            ->columnSpanFull(),
                    ]),
            ]);
    }
}
