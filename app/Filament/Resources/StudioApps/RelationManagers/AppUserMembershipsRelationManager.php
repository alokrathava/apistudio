<?php

namespace App\Filament\Resources\StudioApps\RelationManagers;

use App\Enums\AppUserMembershipStatus;
use App\Enums\AppUserRole;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\KeyValue;
use Filament\Forms\Components\Select;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class AppUserMembershipsRelationManager extends RelationManager
{
    protected static string $relationship = 'appUserMemberships';

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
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

                KeyValue::make('permissions')
                    ->nullable()
                    ->columnSpanFull(),
            ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('user_id')
            ->columns([
                TextColumn::make('user.email')
                    ->label('User')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('user.name')
                    ->label('Name')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('role')
                    ->badge()
                    ->sortable(),

                TextColumn::make('status')
                    ->badge()
                    ->color(fn (AppUserMembershipStatus $state): string => $state->getColor())
                    ->sortable(),

                TextColumn::make('joined_at')
                    ->dateTime()
                    ->sortable()
                    ->placeholder('Not set'),

                TextColumn::make('last_active_at')
                    ->dateTime()
                    ->sortable()
                    ->placeholder('Never'),
            ])
            ->filters([
                SelectFilter::make('role')
                    ->options(AppUserRole::class),

                SelectFilter::make('status')
                    ->options(AppUserMembershipStatus::class),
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
