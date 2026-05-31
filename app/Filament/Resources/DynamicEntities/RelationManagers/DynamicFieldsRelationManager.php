<?php

namespace App\Filament\Resources\DynamicEntities\RelationManagers;

use App\Enums\DynamicFieldType;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class DynamicFieldsRelationManager extends RelationManager
{
    protected static string $relationship = 'dynamicFields';

    public function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Field Definition')
                ->columns(2)
                ->schema([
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
                ]),
        ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('label')
            ->columns([
                TextColumn::make('sort_order')
                    ->label('#')
                    ->sortable(),

                TextColumn::make('key')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('label')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('type')
                    ->badge()
                    ->sortable(),

                IconColumn::make('is_required')
                    ->label('Required')
                    ->boolean(),

                IconColumn::make('is_unique')
                    ->label('Unique')
                    ->boolean(),

                IconColumn::make('is_searchable')
                    ->label('Searchable')
                    ->boolean(),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make(),
            ])
            ->toolbarActions([
                CreateAction::make(),
            ])
            ->defaultSort('sort_order');
    }
}
