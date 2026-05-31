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
                        ->label('Studio App')
                        ->relationship('studioApp', 'name')
                        ->searchable()
                        ->preload()
                        ->required(),

                    TextInput::make('key')
                        ->required()
                        ->maxLength(100)
                        ->alphaDash()
                        ->helperText('Unique key within this app'),

                    TextInput::make('name')
                        ->required()
                        ->maxLength(255),

                    Select::make('category')
                        ->options(collect(DeviceCategory::cases())->mapWithKeys(fn ($case) => [$case->value => $case->getLabel()]))
                        ->nullable(),

                    Textarea::make('description')
                        ->nullable()
                        ->columnSpanFull(),

                    Textarea::make('capabilities')
                        ->nullable()
                        ->columnSpanFull()
                        ->helperText('Optional JSON capabilities array'),

                    Textarea::make('metadata')
                        ->nullable()
                        ->columnSpanFull()
                        ->helperText('Optional JSON metadata'),

                    Toggle::make('is_enabled')
                        ->label('Enabled')
                        ->default(true),
                ]),
        ]);
    }
}
