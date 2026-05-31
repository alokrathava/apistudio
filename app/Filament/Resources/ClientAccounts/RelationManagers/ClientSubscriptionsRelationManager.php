<?php

namespace App\Filament\Resources\ClientAccounts\RelationManagers;

use App\Enums\ClientSubscriptionStatus;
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

class ClientSubscriptionsRelationManager extends RelationManager
{
    protected static string $relationship = 'clientSubscriptions';

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('subscription_plan_id')
                    ->label('Plan')
                    ->relationship('subscriptionPlan', 'name')
                    ->searchable()
                    ->preload()
                    ->nullable(),

                Select::make('status')
                    ->options(ClientSubscriptionStatus::class)
                    ->required()
                    ->default(ClientSubscriptionStatus::Trialing->value),

                DateTimePicker::make('starts_at')->nullable(),
                DateTimePicker::make('trial_ends_at')->nullable(),
                DateTimePicker::make('current_period_starts_at')->nullable(),
                DateTimePicker::make('current_period_ends_at')->nullable(),
                DateTimePicker::make('ends_at')->nullable(),
                DateTimePicker::make('cancelled_at')->nullable(),

                KeyValue::make('metadata')
                    ->nullable()
                    ->columnSpanFull(),
            ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('status')
            ->columns([
                TextColumn::make('subscriptionPlan.name')
                    ->label('Plan')
                    ->placeholder('No plan')
                    ->sortable(),

                TextColumn::make('status')
                    ->badge()
                    ->sortable(),

                TextColumn::make('trial_ends_at')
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
                SelectFilter::make('status')
                    ->options(ClientSubscriptionStatus::class),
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
