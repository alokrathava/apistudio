<?php

namespace App\Filament\Resources\AppUserMemberships\Schemas;

use App\Enums\AppUserMembershipStatus;
use App\Enums\AppUserRole;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\KeyValue;
use Filament\Forms\Components\Select;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class AppUserMembershipForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make()
                    ->columns(2)
                    ->schema([
                        Select::make('studio_app_id')
                            ->label('Studio App')
                            ->relationship('studioApp', 'name')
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
                            ->options(AppUserRole::class)
                            ->required(),

                        Select::make('status')
                            ->options(AppUserMembershipStatus::class)
                            ->required(),

                        DateTimePicker::make('joined_at')
                            ->nullable(),

                        DateTimePicker::make('last_active_at')
                            ->nullable(),

                        KeyValue::make('permissions')
                            ->nullable()
                            ->columnSpanFull(),
                    ]),
            ]);
    }
}
