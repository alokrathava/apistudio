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
                        ->label('API App')
                        ->relationship('studioApp', 'name')
                        ->searchable()
                        ->preload()
                        ->required(),

                    TextInput::make('key')
                        ->required()
                        ->maxLength(255)
                        ->alphaDash()
                        ->helperText('Unique key within this app, e.g. qr_pre_registration, host_notifications, visitor_badges.'),

                    TextInput::make('name')
                        ->required()
                        ->maxLength(255)
                        ->helperText('Human-readable name, e.g. QR Pre-Registration.'),

                    Textarea::make('description')
                        ->nullable()
                        ->columnSpanFull(),

                    Toggle::make('is_enabled')
                        ->label('Enabled')
                        ->helperText('Main on/off switch for this feature flag.'),

                    Toggle::make('is_public')
                        ->label('Public')
                        ->helperText('Public flags are returned by /api/{app}/feature-flags. Private flags are server-side only.'),
                ]),

            Section::make('Rollout & Scheduling')
                ->collapsible()
                ->collapsed()
                ->columns(2)
                ->schema([
                    TextInput::make('rollout_percentage')
                        ->numeric()
                        ->nullable()
                        ->minValue(0)
                        ->maxValue(100)
                        ->suffix('%')
                        ->helperText('Reserved for partial rollout logic. 100 = everyone, 0 = no one.'),

                    DateTimePicker::make('starts_at')
                        ->nullable()
                        ->label('Starts At')
                        ->helperText('Leave blank to activate immediately.'),

                    DateTimePicker::make('ends_at')
                        ->nullable()
                        ->label('Ends At')
                        ->helperText('Leave blank to never expire.'),

                    Textarea::make('conditions')
                        ->nullable()
                        ->columnSpanFull()
                        ->helperText('Optional JSON conditions for conditional evaluation, e.g. {"plan": "premium"}.'),
                ]),
        ]);
    }
}
