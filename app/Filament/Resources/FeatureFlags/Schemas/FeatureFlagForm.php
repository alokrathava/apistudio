<?php

namespace App\Filament\Resources\FeatureFlags\Schemas;

use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class FeatureFlagForm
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
                        ->helperText('Unique key within this app, e.g. dark_mode'),

                    TextInput::make('name')
                        ->required()
                        ->maxLength(255),

                    TextInput::make('rollout_percentage')
                        ->numeric()
                        ->nullable()
                        ->minValue(0)
                        ->maxValue(100)
                        ->suffix('%')
                        ->helperText('Optional rollout percentage (0–100)'),

                    DateTimePicker::make('starts_at')
                        ->nullable()
                        ->label('Starts At')
                        ->helperText('Leave blank to start immediately'),

                    DateTimePicker::make('ends_at')
                        ->nullable()
                        ->label('Ends At')
                        ->helperText('Leave blank to never expire'),

                    Textarea::make('description')
                        ->nullable()
                        ->columnSpanFull(),

                    Textarea::make('conditions')
                        ->nullable()
                        ->columnSpanFull()
                        ->helperText('Optional JSON conditions for conditional evaluation'),

                    Toggle::make('is_enabled')
                        ->label('Enabled'),

                    Toggle::make('is_public')
                        ->label('Public')
                        ->helperText('Public flags are returned by the feature flags API'),
                ]),
        ]);
    }
}
