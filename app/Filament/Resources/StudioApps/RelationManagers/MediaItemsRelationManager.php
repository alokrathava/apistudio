<?php

namespace App\Filament\Resources\StudioApps\RelationManagers;

use App\Enums\MediaVisibility;
use App\Models\MediaItem;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class MediaItemsRelationManager extends RelationManager
{
    protected static string $relationship = 'mediaItems';

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('title')
                    ->nullable()
                    ->maxLength(255),

                TextInput::make('alt_text')
                    ->label('Alt Text')
                    ->nullable()
                    ->maxLength(255),

                Select::make('visibility')
                    ->options(collect(MediaVisibility::cases())->mapWithKeys(fn ($case) => [$case->value => $case->getLabel()]))
                    ->default(MediaVisibility::Private->value)
                    ->required(),

                Textarea::make('description')
                    ->nullable()
                    ->columnSpanFull(),
            ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('original_name')
            ->columns([
                TextColumn::make('original_name')
                    ->label('File')
                    ->searchable()
                    ->sortable()
                    ->limit(40),

                TextColumn::make('mime_type')
                    ->label('Type')
                    ->badge()
                    ->sortable(),

                TextColumn::make('size_bytes')
                    ->label('Size')
                    ->formatStateUsing(fn (int $state): string => $state >= 1048576
                        ? round($state / 1048576, 2).' MB'
                        : round($state / 1024, 2).' KB')
                    ->sortable(),

                TextColumn::make('visibility')
                    ->badge()
                    ->sortable(),

                TextColumn::make('archived_at')
                    ->label('Archived')
                    ->placeholder('Active')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(),

                TextColumn::make('created_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('visibility')
                    ->options([
                        'public' => 'Public',
                        'private' => 'Private',
                        'internal' => 'Internal',
                    ]),

                TernaryFilter::make('archived')
                    ->label('Archived')
                    ->trueLabel('Archived only')
                    ->falseLabel('Active only')
                    ->queries(
                        true: fn (Builder $query) => $query->whereNotNull('archived_at'),
                        false: fn (Builder $query) => $query->whereNull('archived_at'),
                        blank: fn (Builder $query) => $query,
                    ),
            ])
            ->recordActions([
                EditAction::make(),
                Action::make('archive')
                    ->label('Archive')
                    ->icon('heroicon-o-archive-box')
                    ->color('warning')
                    ->requiresConfirmation()
                    ->visible(fn (MediaItem $record): bool => ! $record->isArchived())
                    ->action(fn (MediaItem $record) => $record->archive()),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
