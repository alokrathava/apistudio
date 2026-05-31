<?php

namespace App\Filament\Resources\MediaItems\Tables;

use App\Models\MediaItem;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class MediaItemsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                ImageColumn::make('path')
                    ->label('Preview')
                    ->disk('public')
                    ->visibility('public')
                    ->toggleable()
                    ->defaultImageUrl(null)
                    ->extraImgAttributes(['class' => 'object-cover'])
                    ->size(40),

                TextColumn::make('original_name')
                    ->label('File')
                    ->searchable()
                    ->sortable()
                    ->limit(40),

                TextColumn::make('studioApp.name')
                    ->label('App')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('mediaCollection.name')
                    ->label('Collection')
                    ->placeholder('—')
                    ->sortable(),

                TextColumn::make('mime_type')
                    ->label('Type')
                    ->badge()
                    ->sortable(),

                TextColumn::make('size_bytes')
                    ->label('Size')
                    ->formatStateUsing(fn (int $state): string => self::formatBytes($state))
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
                SelectFilter::make('studio_app_id')
                    ->label('API App')
                    ->relationship('studioApp', 'name')
                    ->searchable()
                    ->preload(),

                SelectFilter::make('media_collection_id')
                    ->label('Collection')
                    ->relationship('mediaCollection', 'name')
                    ->searchable()
                    ->preload(),

                SelectFilter::make('visibility')
                    ->options([
                        'public' => 'Public',
                        'private' => 'Private',
                        'internal' => 'Internal',
                    ]),

                SelectFilter::make('mime_type')
                    ->label('MIME Type')
                    ->options(fn (): array => MediaItem::query()->whereNotNull('mime_type')->distinct()->pluck('mime_type', 'mime_type')->toArray()),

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
                Action::make('restore')
                    ->label('Restore')
                    ->icon('heroicon-o-arrow-uturn-left')
                    ->color('success')
                    ->visible(fn (MediaItem $record): bool => $record->isArchived())
                    ->action(fn (MediaItem $record) => $record->forceFill(['archived_at' => null])->save()),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ])
            ->defaultSort('created_at', 'desc')
            ->emptyStateHeading('No uploaded files yet')
            ->emptyStateDescription('Files uploaded through the Media API will appear here. Make sure the Media feature is enabled for your app.');
    }

    private static function formatBytes(int $bytes): string
    {
        if ($bytes >= 1048576) {
            return round($bytes / 1048576, 2).' MB';
        }

        if ($bytes >= 1024) {
            return round($bytes / 1024, 2).' KB';
        }

        return $bytes.' B';
    }
}
