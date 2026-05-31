<?php

namespace App\Filament\Resources\Users\Schemas;

use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Support\Facades\Hash;

class UserForm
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
                            ->maxLength(255),

                        TextInput::make('email')
                            ->email()
                            ->required()
                            ->unique(ignoreRecord: true)
                            ->maxLength(255),

                        TextInput::make('password')
                            ->password()
                            ->revealable()
                            ->required()
                            ->minLength(8)
                            ->confirmed()
                            ->visibleOn('create'),

                        TextInput::make('password_confirmation')
                            ->password()
                            ->revealable()
                            ->label('Confirm Password')
                            ->required()
                            ->visibleOn('create'),

                        TextInput::make('new_password')
                            ->password()
                            ->revealable()
                            ->label('New Password')
                            ->minLength(8)
                            ->confirmed()
                            ->visibleOn('edit')
                            ->dehydrated(fn ($state) => filled($state))
                            ->dehydrateStateUsing(fn ($state) => Hash::make($state))
                            ->nullable(),

                        TextInput::make('new_password_confirmation')
                            ->password()
                            ->revealable()
                            ->label('Confirm New Password')
                            ->visibleOn('edit')
                            ->nullable(),
                    ]),
            ]);
    }
}
