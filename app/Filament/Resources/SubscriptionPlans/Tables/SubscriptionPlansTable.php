<?php

namespace App\Filament\Resources\SubscriptionPlans\Tables;

use App\Enums\SubscriptionPlanStatus;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ForceDeleteBulkAction;
use Filament\Actions\RestoreBulkAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;

class SubscriptionPlansTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')
                    ->searchable()
                    ->sortable()
                    ->weight('bold'),

                TextColumn::make('key')
                    ->searchable()
                    ->sortable()
                    ->copyable()
                    ->color('gray'),

                TextColumn::make('status')
                    ->badge()
                    ->sortable(),

                TextColumn::make('price_cents')
                    ->label('Price')
                    ->formatStateUsing(fn (int $state, $record): string => number_format($state / 100, 2).' '.($record->currency ?? 'CAD'))
                    ->sortable(),

                TextColumn::make('billing_interval')
                    ->badge()
                    ->color('gray')
                    ->placeholder('—')
                    ->sortable(),

                IconColumn::make('is_public')
                    ->label('Public')
                    ->boolean()
                    ->sortable(),

                TextColumn::make('sort_order')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                TrashedFilter::make(),

                SelectFilter::make('status')
                    ->options(SubscriptionPlanStatus::class),

                TernaryFilter::make('is_public')
                    ->label('Public')
                    ->trueLabel('Public only')
                    ->falseLabel('Private only'),

                SelectFilter::make('billing_interval')
                    ->options([
                        'monthly' => 'Monthly',
                        'yearly' => 'Yearly',
                        'one_time' => 'One-time',
                        'custom' => 'Custom',
                    ]),
            ])
            ->recordActions([
                EditAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                    ForceDeleteBulkAction::make(),
                    RestoreBulkAction::make(),
                ]),
            ])
            ->defaultSort('sort_order', 'asc');
    }
}
