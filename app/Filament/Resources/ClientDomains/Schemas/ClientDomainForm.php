<?php

namespace App\Filament\Resources\ClientDomains\Schemas;

use App\Enums\ClientDomainStatus;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\KeyValue;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class ClientDomainForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make()
                    ->columns(2)
                    ->schema([
                        Select::make('client_account_id')
                            ->label('Organization')
                            ->relationship('clientAccount', 'name')
                            ->searchable()
                            ->preload()
                            ->required(),

                        TextInput::make('domain')
                            ->required()
                            ->maxLength(255)
                            ->unique(ignoreRecord: true)
                            ->helperText('Domain records are stored for future custom domain routing. Real domain routing is not yet active.'),

                        Select::make('status')
                            ->options(ClientDomainStatus::class)
                            ->required()
                            ->default(ClientDomainStatus::Pending->value),

                        TextInput::make('verification_token')
                            ->maxLength(255)
                            ->nullable()
                            ->helperText('Auto-generated token for domain ownership verification.'),

                        DateTimePicker::make('verified_at')->nullable(),
                        DateTimePicker::make('primary_at')->nullable(),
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
