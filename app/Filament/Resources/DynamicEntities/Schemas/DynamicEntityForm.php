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
                        ->label('API App')
                        ->relationship('studioApp', 'name')
                        ->searchable()
                        ->preload()
                        ->required(),

                    TextInput::make('name')
                        ->required()
                        ->maxLength(255)
                        ->helperText('Human-readable model name, e.g. Visitors, Hosts, Visits, Invitations.'),

                    TextInput::make('slug')
                        ->required()
                        ->maxLength(255)
                        ->helperText('Internal identifier within the app, e.g. visitors, hosts.'),

                    TextInput::make('api_path')
                        ->label('API Path')
                        ->required()
                        ->maxLength(255)
                        ->helperText('URL segment for generated endpoints, e.g. visitors → /api/{app}/entities/visitors'),

                    Textarea::make('description')
                        ->columnSpanFull()
                        ->nullable(),
                ]),

            Section::make('Access Control')
                ->columns(3)
                ->schema([
                    Toggle::make('is_enabled')
                        ->label('Enabled')
                        ->default(true)
                        ->helperText('Disabled models will not respond to API requests.'),

                    Toggle::make('is_public')
                        ->label('Public (unauthenticated read)')
                        ->default(false)
                        ->helperText('Allow unauthenticated read access. Leave off for member-only models.'),
                ]),

            Section::make('Allowed Operations')
                ->columns(4)
                ->schema([
                    Toggle::make('allow_create')->label('Create')->default(true),
                    Toggle::make('allow_read')->label('Read')->default(true),
                    Toggle::make('allow_update')->label('Update')->default(true),
                    Toggle::make('allow_delete')->label('Delete')->default(true),
                ]),

            Section::make('Advanced')
                ->collapsible()
                ->collapsed()
                ->schema([
                    Textarea::make('metadata')
                        ->nullable()
                        ->helperText('Optional JSON metadata for this Data Model.'),
                ]),
        ]);
    }
}
