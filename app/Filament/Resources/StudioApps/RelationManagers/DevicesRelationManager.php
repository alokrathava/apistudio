<?php

namespace App\Filament\Resources\StudioApps\RelationManagers;

use App\Enums\DeviceStatus;
use App\Enums\DeviceTrustLevel;
use App\Models\Device;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class DevicesRelationManager extends RelationManager
{
    protected static string $relationship = 'devices';

    public function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('name')
                ->nullable()
                ->maxLength(255),

            TextInput::make('external_id')
                ->label('External ID')
                ->nullable()
                ->maxLength(255),

            TextInput::make('platform')
                ->nullable()
                ->maxLength(100),

            Select::make('status')
                ->options(collect(DeviceStatus::cases())->mapWithKeys(fn ($case) => [$case->value => $case->getLabel()]))
                ->required(),

            Select::make('trust_level')
                ->label('Trust Level')
                ->options(collect(DeviceTrustLevel::cases())->mapWithKeys(fn ($case) => [$case->value => $case->getLabel()]))
                ->required(),
        ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('uuid')
            ->columns([
                TextColumn::make('name')
                    ->searchable()
                    ->sortable()
                    ->placeholder('—'),

                TextColumn::make('platform')
                    ->sortable()
                    ->placeholder('—'),

                TextColumn::make('status')
                    ->badge()
                    ->sortable(),

                TextColumn::make('trust_level')
                    ->label('Trust')
                    ->badge()
                    ->sortable(),

                TextColumn::make('last_seen_at')
                    ->label('Last Seen')
                    ->dateTime()
                    ->sortable()
                    ->placeholder('Never'),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->options(collect(DeviceStatus::cases())->mapWithKeys(fn ($case) => [$case->value => $case->getLabel()])),

                SelectFilter::make('trust_level')
                    ->label('Trust Level')
                    ->options(collect(DeviceTrustLevel::cases())->mapWithKeys(fn ($case) => [$case->value => $case->getLabel()])),
            ])
            ->recordActions([
                EditAction::make(),
                Action::make('revoke')
                    ->label('Revoke')
                    ->icon('heroicon-o-no-symbol')
                    ->color('danger')
                    ->requiresConfirmation()
                    ->visible(fn (Device $record): bool => ! $record->isRevoked())
                    ->action(fn (Device $record) => $record->revoke()),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
