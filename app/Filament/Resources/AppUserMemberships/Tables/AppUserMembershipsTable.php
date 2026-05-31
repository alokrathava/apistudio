<?php

namespace App\Filament\Resources\AppUserMemberships\Tables;

use App\Enums\AppUserMembershipStatus;
use App\Enums\AppUserRole;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class AppUserMembershipsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('studioApp.name')
                    ->label('App')
                    ->searchable()
                    ->sortable(),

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
                SelectFilter::make('studio_app_id')
                    ->label('App')
                    ->relationship('studioApp', 'name')
                    ->searchable()
                    ->preload(),

                SelectFilter::make('role')
                    ->options(AppUserRole::class),

                SelectFilter::make('status')
                    ->options(AppUserMembershipStatus::class),
            ])
            ->recordActions([
                EditAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
