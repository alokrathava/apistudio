<?php

namespace App\Filament\Resources\ClientSubscriptions\Tables;

use App\Enums\ClientSubscriptionStatus;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class ClientSubscriptionsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('clientAccount.name')
                    ->label('Client')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('subscriptionPlan.name')
                    ->label('Plan')
                    ->placeholder('No plan')
                    ->sortable(),

                TextColumn::make('status')
                    ->badge()
                    ->sortable(),

                TextColumn::make('trial_ends_at')
                    ->label('Trial ends')
                    ->dateTime()
                    ->sortable()
                    ->placeholder('—'),

                TextColumn::make('current_period_ends_at')
                    ->label('Period ends')
                    ->dateTime()
                    ->sortable()
                    ->placeholder('—'),
            ])
            ->filters([
                SelectFilter::make('client_account_id')
                    ->label('Client')
                    ->relationship('clientAccount', 'name')
                    ->searchable()
                    ->preload(),

                SelectFilter::make('subscription_plan_id')
                    ->label('Plan')
                    ->relationship('subscriptionPlan', 'name')
                    ->searchable()
                    ->preload(),

                SelectFilter::make('status')
                    ->options(ClientSubscriptionStatus::class),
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
