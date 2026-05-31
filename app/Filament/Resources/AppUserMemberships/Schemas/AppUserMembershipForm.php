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
                            ->label('API App')
                            ->relationship('studioApp', 'name')
                            ->searchable()
                            ->preload()
                            ->required()
                            ->helperText('The API App this user will have access to.'),

                        Select::make('user_id')
                            ->label('User')
                            ->relationship('user', 'email')
                            ->searchable()
                            ->preload()
                            ->required(),

                        Select::make('role')
                            ->options(AppUserRole::class)
                            ->required()
                            ->helperText('Role inside this API App. Different from Filament admin roles.'),

                        Select::make('status')
                            ->options(AppUserMembershipStatus::class)
                            ->required()
                            ->helperText('Only active members can access protected app APIs.'),

                        DateTimePicker::make('joined_at')
                            ->nullable(),

                        DateTimePicker::make('last_active_at')
                            ->nullable(),

                        KeyValue::make('permissions')
                            ->nullable()
                            ->columnSpanFull()
                            ->helperText('Optional JSON key-value permissions for fine-grained access control.'),
                    ]),
            ]);
    }
}
