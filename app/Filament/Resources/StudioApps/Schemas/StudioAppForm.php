<?php

namespace App\Filament\Resources\StudioApps\Schemas;

use App\Enums\StudioAppStatus;
use Filament\Forms\Components\KeyValue;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Support\Str;

class StudioAppForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make()
                    ->columns(2)
                    ->schema([
                        Select::make('client_account_id')
                            ->label('Client Account')
                            ->relationship('clientAccount', 'name')
                            ->searchable()
                            ->preload()
                            ->nullable()
                            ->placeholder('No client (standalone app)'),

                        TextInput::make('name')
                            ->required()
                            ->maxLength(255)
                            ->live(onBlur: true)
                            ->afterStateUpdated(function (string $operation, ?string $state, callable $set): void {
                                if ($operation === 'create' && $state) {
                                    $set('slug', Str::slug($state));
                                    $set('api_namespace', Str::slug($state));
                                }
                            }),

                        Select::make('status')
                            ->options(StudioAppStatus::class)
                            ->required()
                            ->default(StudioAppStatus::Active->value),

                        TextInput::make('slug')
                            ->required()
                            ->maxLength(255)
                            ->unique(ignoreRecord: true)
                            ->alphaDash(),

                        TextInput::make('api_namespace')
                            ->label('API Namespace')
                            ->required()
                            ->maxLength(255)
                            ->unique(ignoreRecord: true)
                            ->alphaDash(),

                        Textarea::make('description')
                            ->columnSpanFull()
                            ->nullable(),

                        Toggle::make('is_enabled')
                            ->default(true),
                    ]),

                Section::make('Metadata')
                    ->collapsible()
                    ->collapsed()
                    ->schema([
                        KeyValue::make('metadata')
                            ->nullable()
                            ->columnSpanFull(),
                    ]),
            ]);
    }
}
