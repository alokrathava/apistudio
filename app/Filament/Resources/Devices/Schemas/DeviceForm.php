<?php

namespace App\Filament\Resources\Devices\Schemas;

use App\Enums\DeviceStatus;
use App\Enums\DeviceTrustLevel;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class DeviceForm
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

                    Select::make('device_type_id')
                        ->label('Device Type')
                        ->relationship('deviceType', 'name')
                        ->searchable()
                        ->preload()
                        ->nullable(),

                    TextInput::make('uuid')
                        ->label('UUID')
                        ->disabled()
                        ->placeholder('Auto-generated'),

                    TextInput::make('external_id')
                        ->label('External ID')
                        ->nullable()
                        ->maxLength(255),

                    TextInput::make('name')
                        ->nullable()
                        ->maxLength(255),
                ]),

            Section::make('Device Info')
                ->columns(2)
                ->schema([
                    TextInput::make('platform')
                        ->nullable()
                        ->maxLength(100),

                    TextInput::make('os_version')
                        ->label('OS Version')
                        ->nullable()
                        ->maxLength(100),

                    TextInput::make('app_version')
                        ->label('App Version')
                        ->nullable()
                        ->maxLength(100),

                    TextInput::make('model')
                        ->nullable()
                        ->maxLength(255),

                    TextInput::make('manufacturer')
                        ->nullable()
                        ->maxLength(255),
                ]),

            Section::make('Status')
                ->columns(2)
                ->schema([
                    Select::make('status')
                        ->options(collect(DeviceStatus::cases())->mapWithKeys(fn ($case) => [$case->value => $case->getLabel()]))
                        ->default(DeviceStatus::Active->value)
                        ->required(),

                    Select::make('trust_level')
                        ->label('Trust Level')
                        ->options(collect(DeviceTrustLevel::cases())->mapWithKeys(fn ($case) => [$case->value => $case->getLabel()]))
                        ->default(DeviceTrustLevel::Unknown->value)
                        ->required(),

                    DateTimePicker::make('registered_at')
                        ->label('Registered At')
                        ->nullable(),

                    DateTimePicker::make('revoked_at')
                        ->label('Revoked At')
                        ->nullable(),
                ]),

            Section::make('Extra Data')
                ->columns(1)
                ->schema([
                    Textarea::make('metadata')
                        ->nullable()
                        ->helperText('Optional JSON metadata'),

                    Textarea::make('capabilities')
                        ->nullable()
                        ->helperText('Optional JSON capabilities'),
                ]),
        ]);
    }
}
