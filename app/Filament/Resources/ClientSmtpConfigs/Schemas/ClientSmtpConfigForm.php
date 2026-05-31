<?php

namespace App\Filament\Resources\ClientSmtpConfigs\Schemas;

use App\Enums\ClientSmtpStatus;
use Filament\Forms\Components\KeyValue;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class ClientSmtpConfigForm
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

                        TextInput::make('name')
                            ->required()
                            ->maxLength(255)
                            ->helperText('Descriptive name for this SMTP configuration, e.g. Transactional Emails.'),

                        Select::make('status')
                            ->options(ClientSmtpStatus::class)
                            ->required()
                            ->default(ClientSmtpStatus::Inactive->value)
                            ->helperText('Email config records are structural only. Real SMTP sending is not implemented yet.'),
                    ]),

                Section::make('Server Settings')
                    ->columns(2)
                    ->schema([
                        TextInput::make('host')
                            ->required()
                            ->maxLength(255),

                        TextInput::make('port')
                            ->numeric()
                            ->nullable(),

                        Select::make('encryption')
                            ->options([
                                'tls' => 'TLS',
                                'ssl' => 'SSL',
                                'none' => 'None',
                            ])
                            ->nullable(),

                        TextInput::make('username')
                            ->maxLength(255)
                            ->nullable(),
                    ]),

                Section::make('Sender Information')
                    ->columns(2)
                    ->schema([
                        TextInput::make('from_name')
                            ->maxLength(255)
                            ->nullable(),

                        TextInput::make('from_email')
                            ->email()
                            ->maxLength(255)
                            ->nullable(),

                        TextInput::make('reply_to_email')
                            ->email()
                            ->maxLength(255)
                            ->nullable(),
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
