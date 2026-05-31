<?php

namespace App\Filament\Resources\AppSettings\Schemas;

use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class AppSettingForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Section::make()
                ->columns(2)
                ->schema([
                    Select::make('studio_app_id')
                        ->label('API App')
                        ->relationship('studioApp', 'name')
                        ->searchable()
                        ->preload()
                        ->required(),

                    TextInput::make('key')
                        ->required()
                        ->maxLength(255)
                        ->alphaDash()
                        ->helperText('Unique key within this app, e.g. support_email or max_upload_size.'),

                    TextInput::make('label')
                        ->nullable()
                        ->maxLength(255)
                        ->helperText('Human-readable label shown in the admin, e.g. Support Email.'),

                    Select::make('type')
                        ->options([
                            'string' => 'String',
                            'integer' => 'Integer',
                            'boolean' => 'Boolean',
                            'float' => 'Float',
                            'json' => 'JSON',
                            'array' => 'Array',
                            'url' => 'URL',
                            'email' => 'Email',
                        ])
                        ->default('string')
                        ->required()
                        ->helperText('Determines how the value is cast and validated.'),

                    Textarea::make('value')
                        ->nullable()
                        ->columnSpanFull()
                        ->helperText('Store as JSON — string: "hello", boolean: true, integer: 42, array: ["a","b"], object: {"key":"val"}.'),

                    Toggle::make('is_public')
                        ->label('Public')
                        ->helperText('Public settings are returned by /api/{app}/settings. Private settings are never exposed.'),

                    Toggle::make('is_encrypted')
                        ->label('Encrypted')
                        ->helperText('Encrypted values are stored hashed and never returned in the API or admin table.'),

                    Textarea::make('description')
                        ->nullable()
                        ->columnSpanFull(),
                ]),

            Section::make('Advanced')
                ->collapsible()
                ->collapsed()
                ->columns(2)
                ->schema([
                    TextInput::make('group')
                        ->nullable()
                        ->maxLength(255)
                        ->helperText('Optional group to categorize settings, e.g. notifications or limits.'),

                    TextInput::make('sort_order')
                        ->numeric()
                        ->default(0)
                        ->minValue(0)
                        ->helperText('Controls display order within a group.'),
                ]),
        ]);
    }
}
