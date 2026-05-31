<?php

namespace App\Filament\Resources\DynamicFields\Schemas;

use App\Enums\DynamicFieldType;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class DynamicFieldForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Field Definition')
                ->columns(2)
                ->schema([
                    Select::make('dynamic_entity_id')
                        ->label('Entity')
                        ->relationship('dynamicEntity', 'name')
                        ->searchable()
                        ->preload()
                        ->required(),

                    TextInput::make('key')
                        ->required()
                        ->maxLength(100)
                        ->helperText('JSON/API-safe key (snake_case)'),

                    TextInput::make('label')
                        ->required()
                        ->maxLength(255),

                    Select::make('type')
                        ->options(collect(DynamicFieldType::cases())->mapWithKeys(fn ($case) => [$case->value => $case->getLabel()]))
                        ->required()
                        ->default(DynamicFieldType::String->value),

                    TextInput::make('sort_order')
                        ->numeric()
                        ->default(0)
                        ->minValue(0),

                    Textarea::make('description')
                        ->columnSpanFull()
                        ->nullable(),
                ]),

            Section::make('Flags')
                ->columns(4)
                ->schema([
                    Toggle::make('is_required')->label('Required')->default(false),
                    Toggle::make('is_unique')->label('Unique')->default(false),
                    Toggle::make('is_searchable')->label('Searchable')->default(false),
                    Toggle::make('is_filterable')->label('Filterable')->default(false),
                ]),

            Section::make('Options & Defaults')
                ->schema([
                    Textarea::make('options')
                        ->nullable()
                        ->helperText('JSON array of allowed enum options, e.g. ["red","blue"]'),

                    Textarea::make('default_value')
                        ->nullable()
                        ->helperText('JSON default, e.g. {"value": "default text"}'),

                    Textarea::make('validation_rules')
                        ->nullable()
                        ->helperText('JSON extra validation rules'),

                    Textarea::make('metadata')
                        ->nullable()
                        ->helperText('Optional JSON metadata'),
                ]),
        ]);
    }
}
