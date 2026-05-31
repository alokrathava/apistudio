<?php

namespace App\Filament\Resources\ClientAccounts\RelationManagers;

use App\Enums\ClientDomainStatus;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\KeyValue;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class ClientDomainsRelationManager extends RelationManager
{
    protected static string $relationship = 'clientDomains';

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('domain')
                    ->required()
                    ->maxLength(255)
                    ->unique(ignoreRecord: true),

                Select::make('status')
                    ->options(ClientDomainStatus::class)
                    ->required()
                    ->default(ClientDomainStatus::Pending->value),

                TextInput::make('verification_token')
                    ->maxLength(255)
                    ->nullable(),

                DateTimePicker::make('verified_at')->nullable(),
                DateTimePicker::make('primary_at')->nullable(),

                KeyValue::make('metadata')
                    ->nullable()
                    ->columnSpanFull(),
            ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('domain')
            ->columns([
                TextColumn::make('domain')
                    ->searchable()
                    ->sortable()
                    ->copyable(),

                TextColumn::make('status')
                    ->badge()
                    ->sortable(),

                TextColumn::make('verified_at')
                    ->dateTime()
                    ->sortable()
                    ->placeholder('Not verified'),

                TextColumn::make('primary_at')
                    ->label('Primary since')
                    ->dateTime()
                    ->sortable()
                    ->placeholder('—'),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->options(ClientDomainStatus::class),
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
