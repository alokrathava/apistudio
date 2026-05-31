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
                        ->label('Data Model')
                        ->relationship('dynamicEntity', 'name')
                        ->searchable()
                        ->preload()
                        ->required(),

                    TextInput::make('key')
                        ->required()
                        ->maxLength(100)
                        ->helperText('JSON property name in API payloads, snake_case, e.g. full_name, badge_number.'),

                    TextInput::make('label')
                        ->required()
                        ->maxLength(255)
                        ->helperText('Human-readable field label, e.g. Full Name.'),

                    Select::make('type')
                        ->options(collect(DynamicFieldType::cases())->mapWithKeys(fn ($case) => [$case->value => $case->getLabel()]))
                        ->required()
                        ->default(DynamicFieldType::String->value)
                        ->helperText('Data type determines validation behavior in API payloads.'),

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
                    Toggle::make('is_required')
                        ->label('Required')
                        ->default(false)
                        ->helperText('Required in create/update payloads.'),
                    Toggle::make('is_unique')
                        ->label('Unique')
                        ->default(false)
                        ->helperText('Must be unique within this Data Model.'),
                    Toggle::make('is_searchable')
                        ->label('Searchable')
                        ->default(false),
                    Toggle::make('is_filterable')
                        ->label('Filterable')
                        ->default(false),
                ]),

            Section::make('Advanced')
                ->collapsible()
                ->collapsed()
                ->schema([
                    Textarea::make('options')
                        ->nullable()
                        ->helperText('For enum type: JSON array of allowed values, e.g. ["guest","vendor","interview","employee"].'),

                    Textarea::make('default_value')
                        ->nullable()
                        ->helperText('Must be valid JSON, e.g. "pending" for string, 0 for integer, false for boolean.'),

                    Textarea::make('validation_rules')
                        ->nullable()
                        ->helperText('Extra Laravel validation rules as JSON, e.g. {"min":1,"max":255}.'),

                    Textarea::make('metadata')
                        ->nullable()
                        ->helperText('Optional JSON metadata for this field.'),
                ]),
        ]);
    }
}
