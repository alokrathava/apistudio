<?php

namespace App\Filament\Resources\ClientSubscriptions\Schemas;

use App\Enums\ClientSubscriptionStatus;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\KeyValue;
use Filament\Forms\Components\Select;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class ClientSubscriptionForm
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
                            ->required(),

                        Select::make('subscription_plan_id')
                            ->label('Plan')
                            ->relationship('subscriptionPlan', 'name')
                            ->searchable()
                            ->preload()
                            ->nullable(),

                        Select::make('status')
                            ->options(ClientSubscriptionStatus::class)
                            ->required()
                            ->default(ClientSubscriptionStatus::Trialing->value),

                        DateTimePicker::make('starts_at')->nullable(),
                        DateTimePicker::make('trial_ends_at')->nullable(),
                        DateTimePicker::make('current_period_starts_at')->nullable(),
                        DateTimePicker::make('current_period_ends_at')->nullable(),
                        DateTimePicker::make('ends_at')->nullable(),
                        DateTimePicker::make('cancelled_at')->nullable(),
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
