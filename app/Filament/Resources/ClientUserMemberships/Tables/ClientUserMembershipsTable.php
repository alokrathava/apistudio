<?php

namespace App\Filament\Resources\ClientUserMemberships\Tables;

use App\Enums\ClientUserMembershipStatus;
use App\Enums\ClientUserRole;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class ClientUserMembershipsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('clientAccount.name')
                    ->label('Client')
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
                    ->sortable(),

                TextColumn::make('joined_at')
                    ->dateTime()
                    ->sortable()
                    ->placeholder('Not set')
                    ->toggleable(),
            ])
            ->filters([
                SelectFilter::make('client_account_id')
                    ->label('Client')
                    ->relationship('clientAccount', 'name')
                    ->searchable()
                    ->preload(),

                SelectFilter::make('role')
                    ->options(ClientUserRole::class),

                SelectFilter::make('status')
                    ->options(ClientUserMembershipStatus::class),
            ])
            ->recordActions([
                EditAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ])
            ->defaultSort('created_at', 'desc');
    }
}
