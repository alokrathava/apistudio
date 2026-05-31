<?php

namespace App\Filament\Resources\DeviceTypes\Schemas;

use App\Enums\DeviceCategory;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class DeviceTypeForm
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
                        ->maxLength(100)
                        ->alphaDash()
                        ->helperText('Unique key within this app, e.g. reception-kiosk, tablet-kiosk, security-desk.'),

                    TextInput::make('name')
                        ->required()
                        ->maxLength(255)
                        ->helperText('Human-readable name, e.g. Reception Kiosk.'),

                    Select::make('category')
                        ->options(collect(DeviceCategory::cases())->mapWithKeys(fn ($case) => [$case->value => $case->getLabel()]))
                        ->nullable()
                        ->helperText('Optional device category for grouping.'),

                    Textarea::make('description')
                        ->nullable()
                        ->columnSpanFull(),

                    Toggle::make('is_enabled')
                        ->label('Enabled')
                        ->default(true)
                        ->helperText('Disabled types will not be accepted during device registration.'),

                    Textarea::make('capabilities')
                        ->nullable()
                        ->columnSpanFull()
                        ->helperText('Optional JSON capabilities array, e.g. ["camera","nfc","printer"].'),

                    Textarea::make('metadata')
                        ->nullable()
                        ->columnSpanFull()
                        ->helperText('Optional JSON metadata.'),
                ]),
        ]);
    }
}
