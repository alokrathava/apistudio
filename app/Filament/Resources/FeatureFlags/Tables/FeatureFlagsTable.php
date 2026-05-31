<?php

namespace App\Filament\Resources\FeatureFlags\Tables;

use App\Models\FeatureFlag;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;

class FeatureFlagsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('studioApp.name')
                    ->label('Studio App')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('key')
                    ->searchable()
                    ->sortable()
                    ->fontFamily('mono'),

                TextColumn::make('name')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('status_badge')
                    ->label('Status')
                    ->badge()
                    ->state(fn (FeatureFlag $record): string => self::resolveStatus($record))
                    ->color(fn (FeatureFlag $record): string => self::resolveStatusColor($record)),

                IconColumn::make('is_enabled')
                    ->label('Enabled')
                    ->boolean()
                    ->sortable(),

                IconColumn::make('is_public')
                    ->label('Public')
                    ->boolean()
                    ->sortable(),

                TextColumn::make('rollout_percentage')
                    ->label('Rollout')
                    ->suffix('%')
                    ->placeholder('—')
                    ->sortable(),

                TextColumn::make('starts_at')
                    ->label('Starts')
                    ->dateTime()
                    ->sortable()
                    ->placeholder('—')
                    ->toggleable(isToggledHiddenByDefault: true),

                TextColumn::make('ends_at')
                    ->label('Ends')
                    ->dateTime()
                    ->sortable()
                    ->placeholder('—')
                    ->toggleable(isToggledHiddenByDefault: true),

                TextColumn::make('created_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('studio_app_id')
                    ->label('Studio App')
                    ->relationship('studioApp', 'name')
                    ->searchable()
                    ->preload(),

                TernaryFilter::make('is_enabled')
                    ->label('Enabled')
                    ->trueLabel('Enabled only')
                    ->falseLabel('Disabled only'),

                TernaryFilter::make('is_public')
                    ->label('Visibility')
                    ->trueLabel('Public only')
                    ->falseLabel('Private only'),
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

    private static function resolveStatus(FeatureFlag $record): string
    {
        if (! $record->is_enabled) {
            return 'Disabled';
        }

        $now = now();

        if ($record->ends_at !== null && $now->isAfter($record->ends_at)) {
            return 'Expired';
        }

        if ($record->starts_at !== null && $now->isBefore($record->starts_at)) {
            return 'Scheduled';
        }

        return 'Active';
    }

    private static function resolveStatusColor(FeatureFlag $record): string
    {
        return match (self::resolveStatus($record)) {
            'Active' => 'success',
            'Scheduled' => 'warning',
            'Expired' => 'gray',
            default => 'danger',
        };
    }
}
