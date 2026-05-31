<?php

namespace App\Filament\Resources\AppModules\Schemas;

use App\Models\StudioApp;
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
                            ->label('Studio App')
                            ->relationship('studioApp', 'name')
                            ->searchable()
                            ->preload()
                            ->required(),

                        Select::make('module_key')
                            ->label('Module Key')
                            ->options([
                                'auth' => 'Auth',
                                'settings' => 'Settings',
                                'feature_flags' => 'Feature Flags',
                                'media' => 'Media',
                                'devices' => 'Devices',
                                'dynamic_api' => 'Dynamic API',
                                'observability' => 'Observability',
                            ])
                            ->required()
                            ->searchable(),

                        TextInput::make('name')
                            ->required()
                            ->maxLength(255),

                        Toggle::make('is_enabled')
                            ->default(true),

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
