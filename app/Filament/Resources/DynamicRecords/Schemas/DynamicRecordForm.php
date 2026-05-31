<?php

namespace App\Filament\Resources\DynamicRecords\Schemas;

use App\Enums\DynamicRecordStatus;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class DynamicRecordForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Record Identity')
                ->columns(2)
                ->schema([
                    Select::make('studio_app_id')
                        ->label('Studio App')
                        ->relationship('studioApp', 'name')
                        ->searchable()
                        ->preload()
                        ->required(),

                    Select::make('dynamic_entity_id')
                        ->label('Entity')
                        ->relationship('dynamicEntity', 'name')
                        ->searchable()
                        ->preload()
                        ->required(),
                ]),

            Section::make('Data')
                ->schema([
                    Textarea::make('data')
                        ->required()
                        ->rows(10)
                        ->helperText('JSON data for this record'),
                ]),

            Section::make('Status')
                ->columns(2)
                ->schema([
                    Select::make('status')
                        ->options(collect(DynamicRecordStatus::cases())->mapWithKeys(fn ($case) => [$case->value => $case->getLabel()]))
                        ->default(DynamicRecordStatus::Published->value)
                        ->required(),

                    DateTimePicker::make('published_at')
                        ->label('Published At')
                        ->nullable(),

                    DateTimePicker::make('archived_at')
                        ->label('Archived At')
                        ->nullable(),
                ]),

            Section::make('Metadata')
                ->schema([
                    Textarea::make('metadata')
                        ->nullable()
                        ->helperText('Optional JSON metadata'),
                ]),
        ]);
    }
}
