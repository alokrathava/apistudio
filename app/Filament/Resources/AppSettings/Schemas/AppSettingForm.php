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
                        ->label('Studio App')
                        ->relationship('studioApp', 'name')
                        ->searchable()
                        ->preload()
                        ->required(),

                    TextInput::make('key')
                        ->required()
                        ->maxLength(255)
                        ->alphaDash()
                        ->helperText('Unique key within this app, e.g. support_email'),

                    TextInput::make('label')
                        ->nullable()
                        ->maxLength(255),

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
                        ->required(),

                    TextInput::make('group')
                        ->nullable()
                        ->maxLength(255)
                        ->helperText('Optional group to categorise settings'),

                    TextInput::make('sort_order')
                        ->numeric()
                        ->default(0)
                        ->minValue(0),

                    Textarea::make('description')
                        ->nullable()
                        ->columnSpanFull(),

                    Textarea::make('value')
                        ->nullable()
                        ->columnSpanFull()
                        ->helperText('Store as JSON — e.g. "hello" for string, 42 for number, true for boolean, {"key":"val"} for object'),

                    Toggle::make('is_public')
                        ->label('Public')
                        ->helperText('Public settings are returned by the settings API'),

                    Toggle::make('is_encrypted')
                        ->label('Encrypted')
                        ->helperText('Encrypted values will not be exposed in the API or admin table'),
                ]),
        ]);
    }
}
