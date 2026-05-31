<?php

namespace App\Filament\Resources\ClientAccounts\RelationManagers;

use App\Enums\ClientSmtpStatus;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\KeyValue;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class ClientSmtpConfigsRelationManager extends RelationManager
{
    protected static string $relationship = 'clientSmtpConfigs';

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('name')
                    ->required()
                    ->maxLength(255),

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

                Select::make('status')
                    ->options(ClientSmtpStatus::class)
                    ->required()
                    ->default(ClientSmtpStatus::Inactive->value),

                KeyValue::make('metadata')
                    ->nullable()
                    ->columnSpanFull(),
            ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('name')
            ->columns([
                TextColumn::make('name')
                    ->searchable()
                    ->sortable()
                    ->weight('bold'),

                TextColumn::make('host')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('from_email')
                    ->searchable()
                    ->placeholder('—'),

                TextColumn::make('status')
                    ->badge()
                    ->sortable(),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->options(ClientSmtpStatus::class),
            ])
            ->headerActions([
                CreateAction::make(),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
