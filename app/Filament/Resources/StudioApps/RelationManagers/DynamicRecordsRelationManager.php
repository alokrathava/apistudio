<?php

namespace App\Filament\Resources\StudioApps\RelationManagers;

use App\Enums\DynamicRecordStatus;
use App\Models\DynamicRecord;
use Filament\Actions\Action;
use Filament\Actions\ViewAction;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class DynamicRecordsRelationManager extends RelationManager
{
    protected static string $relationship = 'dynamicRecords';

    public function isReadOnly(): bool
    {
        return true;
    }

    public function form(Schema $schema): Schema
    {
        return $schema->components([]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('uuid')
            ->columns([
                TextColumn::make('dynamicEntity.name')
                    ->label('Entity')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('uuid')
                    ->label('UUID')
                    ->searchable()
                    ->limit(20),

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

                TextColumn::make('created_at')
                    ->dateTime()
                    ->sortable(),
            ])
            ->filters([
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
                Action::make('archive')
                    ->label('Archive')
                    ->icon('heroicon-o-archive-box')
                    ->color('gray')
                    ->requiresConfirmation()
                    ->visible(fn (DynamicRecord $record): bool => ! $record->isArchived())
                    ->action(fn (DynamicRecord $record) => $record->archive()),
            ])
            ->defaultSort('created_at', 'desc');
    }
}
