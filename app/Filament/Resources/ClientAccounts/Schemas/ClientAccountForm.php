<?php

namespace App\Filament\Resources\ClientAccounts\Schemas;

use App\Enums\ClientAccountStatus;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\KeyValue;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Support\Str;

class ClientAccountForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make()
                    ->columns(2)
                    ->schema([
                        TextInput::make('name')
                            ->required()
                            ->maxLength(255)
                            ->live(onBlur: true)
                            ->helperText('Organization or client name, e.g. Acme Corp.')
                            ->afterStateUpdated(function (string $operation, ?string $state, callable $set): void {
                                if ($operation === 'create' && $state) {
                                    $set('slug', Str::slug($state));
                                }
                            }),

                        TextInput::make('slug')
                            ->required()
                            ->maxLength(255)
                            ->unique(ignoreRecord: true)
                            ->alphaDash()
                            ->helperText('Internal identifier, auto-generated from name.'),

                        TextInput::make('legal_name')
                            ->maxLength(255)
                            ->nullable(),

                        Select::make('status')
                            ->options(ClientAccountStatus::class)
                            ->required()
                            ->default(ClientAccountStatus::Active->value),

                        TextInput::make('country')
                            ->maxLength(10)
                            ->nullable(),

                        TextInput::make('timezone')
                            ->maxLength(100)
                            ->nullable(),
                    ]),

                Section::make('Contact Information')
                    ->columns(2)
                    ->schema([
                        TextInput::make('contact_name')
                            ->maxLength(255)
                            ->nullable(),

                        TextInput::make('contact_email')
                            ->email()
                            ->maxLength(255)
                            ->nullable(),

                        TextInput::make('contact_phone')
                            ->tel()
                            ->maxLength(50)
                            ->nullable(),

                        TextInput::make('website_url')
                            ->url()
                            ->maxLength(255)
                            ->nullable(),

                        TextInput::make('billing_email')
                            ->email()
                            ->maxLength(255)
                            ->nullable(),

                        TextInput::make('support_email')
                            ->email()
                            ->maxLength(255)
                            ->nullable(),
                    ]),

                Section::make('Lifecycle Dates')
                    ->columns(3)
                    ->collapsible()
                    ->collapsed()
                    ->schema([
                        DateTimePicker::make('onboarded_at')
                            ->nullable(),

                        DateTimePicker::make('suspended_at')
                            ->nullable(),

                        DateTimePicker::make('archived_at')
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
