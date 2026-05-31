<?php

namespace App\Filament\Resources\MediaCollections\Schemas;

use App\Enums\MediaVisibility;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Support\Str;

class MediaCollectionForm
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

                    TextInput::make('name')
                        ->required()
                        ->maxLength(255)
                        ->live(onBlur: true)
                        ->afterStateUpdated(fn ($state, callable $set) => $set('slug', Str::slug($state))),

                    TextInput::make('slug')
                        ->required()
                        ->maxLength(255)
                        ->alphaDash()
                        ->helperText('Unique slug within this app'),

                    Select::make('visibility')
                        ->options(collect(MediaVisibility::cases())->mapWithKeys(fn ($case) => [$case->value => $case->getLabel()]))
                        ->default(MediaVisibility::Private->value)
                        ->required(),

                    Textarea::make('description')
                        ->nullable()
                        ->columnSpanFull(),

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
