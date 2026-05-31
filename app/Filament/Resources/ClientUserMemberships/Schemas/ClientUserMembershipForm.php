<?php

namespace App\Filament\Resources\ClientUserMemberships\Schemas;

use App\Enums\ClientUserMembershipStatus;
use App\Enums\ClientUserRole;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\KeyValue;
use Filament\Forms\Components\Select;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class ClientUserMembershipForm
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

                        Select::make('user_id')
                            ->label('User')
                            ->relationship('user', 'email')
                            ->searchable()
                            ->preload()
                            ->required(),

                        Select::make('role')
                            ->options(ClientUserRole::class)
                            ->required(),

                        Select::make('status')
                            ->options(ClientUserMembershipStatus::class)
                            ->required()
                            ->default(ClientUserMembershipStatus::Active->value),

                        DateTimePicker::make('joined_at')
                            ->nullable(),

                        DateTimePicker::make('last_active_at')
                            ->nullable(),
                    ]),

                Section::make('Permissions')
                    ->collapsible()
                    ->collapsed()
                    ->schema([
                        KeyValue::make('permissions')
                            ->nullable()
                            ->columnSpanFull(),
                    ]),
            ]);
    }
}
