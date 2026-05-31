<?php

namespace App\Filament\Resources\DynamicRecords\Tables;

use App\Enums\DynamicRecordStatus;
use App\Models\DynamicRecord;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class DynamicRecordsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('studioApp.name')
                    ->label('App')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('dynamicEntity.name')
                    ->label('Entity')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('uuid')
                    ->label('UUID')
                    ->searchable()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: false),

                TextColumn::make('status')
                    ->badge()
                    ->sortable()
                    ->color(fn (DynamicRecordStatus $state): string => match ($state) {
                        DynamicRecordStatus::Published => 'success',
                        DynamicRecordStatus::Draft => 'warning',
                        DynamicRecordStatus::Archived => 'gray',
                    }),

                TextColumn::make('published_at')
                    ->label('Published')
                    ->dateTime()
                    ->sortable()
                    ->placeholder('—'),

                TextColumn::make('archived_at')
                    ->label('Archived')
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
                    ->label('App')
                    ->relationship('studioApp', 'name')
                    ->searchable()
                    ->preload(),

                SelectFilter::make('dynamic_entity_id')
                    ->label('Entity')
                    ->relationship('dynamicEntity', 'name')
                    ->searchable()
                    ->preload(),

                SelectFilter::make('status')
                    ->options(collect(DynamicRecordStatus::cases())->mapWithKeys(fn ($case) => [$case->value => $case->getLabel()])),
            ])
            ->recordActions([
                ViewAction::make(),
                EditAction::make(),

                Action::make('publish')
                    ->label('Publish')
                    ->icon('heroicon-o-check-circle')
                    ->color('success')
                    ->requiresConfirmation()
                    ->visible(fn (DynamicRecord $record): bool => ! $record->isPublished())
                    ->action(fn (DynamicRecord $record) => $record->publish()),

                Action::make('archive')
                    ->label('Archive')
                    ->icon('heroicon-o-archive-box')
                    ->color('gray')
                    ->requiresConfirmation()
                    ->visible(fn (DynamicRecord $record): bool => ! $record->isArchived())
                    ->action(fn (DynamicRecord $record) => $record->archive()),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ])
            ->defaultSort('created_at', 'desc');
    }
}
