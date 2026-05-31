<?php

namespace App\Filament\Resources\AppKeys\Schemas;

use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TagsInput;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class AppKeyForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make()
                    ->columns(2)
                    ->schema([
                        Select::make('studio_app_id')
                            ->label('API App')
                            ->relationship('studioApp', 'name')
                            ->searchable()
                            ->preload()
                            ->required()
                            ->disabledOn('edit'),

                        TextInput::make('name')
                            ->required()
                            ->maxLength(255)
                            ->helperText('Descriptive name for this key, e.g. Production Server, CI/CD Pipeline.'),

                        TagsInput::make('abilities')
                            ->nullable()
                            ->placeholder('Add ability...')
                            ->helperText('Specify scopes or abilities for this key, e.g. read, write, admin.')
                            ->columnSpanFull(),

                        DateTimePicker::make('expires_at')
                            ->nullable()
                            ->label('Expires At')
                            ->helperText('Leave blank for a non-expiring key. Set a date to auto-revoke after that time.'),
                    ]),
            ]);
    }
}
