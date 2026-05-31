<?php

namespace App\Filament\Resources\DynamicEntities\Schemas;

use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class DynamicEntityForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Identity')
                ->columns(2)
                ->schema([
                    Select::make('studio_app_id')
                        ->label('Studio App')
                        ->relationship('studioApp', 'name')
                        ->searchable()
                        ->preload()
                        ->required(),

                    TextInput::make('name')
                        ->required()
                        ->maxLength(255),

                    TextInput::make('slug')
                        ->required()
                        ->maxLength(255)
                        ->helperText('Unique identifier within the app (e.g. products, blog-posts)'),

                    TextInput::make('api_path')
                        ->label('API Path')
                        ->required()
                        ->maxLength(255)
                        ->helperText('URL-safe path segment used in API routes (e.g. products)'),

                    Textarea::make('description')
                        ->columnSpanFull()
                        ->nullable(),
                ]),

            Section::make('Access Control')
                ->columns(3)
                ->schema([
                    Toggle::make('is_enabled')
                        ->label('Enabled')
                        ->default(true),

                    Toggle::make('is_public')
                        ->label('Public (no auth to read)')
                        ->default(false),
                ]),

            Section::make('Allowed Operations')
                ->columns(4)
                ->schema([
                    Toggle::make('allow_create')->label('Create')->default(true),
                    Toggle::make('allow_read')->label('Read')->default(true),
                    Toggle::make('allow_update')->label('Update')->default(true),
                    Toggle::make('allow_delete')->label('Delete')->default(true),
                ]),

            Section::make('Metadata')
                ->schema([
                    Textarea::make('metadata')
                        ->nullable()
                        ->helperText('Optional JSON metadata'),
                ]),
        ]);
    }
}
