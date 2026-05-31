<?php

namespace App\Filament\Resources\StudioApps\Tables;

use App\Enums\StudioAppStatus;
use App\Filament\Resources\StudioApps\StudioAppResource;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ForceDeleteBulkAction;
use Filament\Actions\RestoreBulkAction;
use Filament\Actions\ViewAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;

class StudioAppsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')
                    ->searchable()
                    ->sortable()
                    ->weight('bold'),

                TextColumn::make('clientAccount.name')
                    ->label('Client')
                    ->searchable()
                    ->sortable()
                    ->placeholder('Standalone')
                    ->toggleable(),

                TextColumn::make('slug')
                    ->searchable()
                    ->sortable()
                    ->copyable()
                    ->color('gray'),

                TextColumn::make('api_namespace')
                    ->label('API Namespace')
                    ->searchable()
                    ->sortable()
                    ->copyable()
                    ->toggleable(),

                TextColumn::make('status')
                    ->badge()
                    ->sortable(),

                IconColumn::make('is_enabled')
                    ->label('Enabled')
                    ->boolean()
                    ->sortable(),

                TextColumn::make('created_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),

                TextColumn::make('deleted_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                TrashedFilter::make(),

                SelectFilter::make('status')
                    ->options(StudioAppStatus::class),

                TernaryFilter::make('is_enabled')
                    ->label('Enabled')
                    ->trueLabel('Enabled only')
                    ->falseLabel('Disabled only'),

                SelectFilter::make('client_account_id')
                    ->label('Client')
                    ->relationship('clientAccount', 'name')
                    ->searchable()
                    ->preload(),
            ])
            ->recordActions([
                Action::make('workspace')
                    ->label('Workspace')
                    ->icon('heroicon-o-squares-2x2')
                    ->color('primary')
                    ->url(fn ($record) => StudioAppResource::getUrl('workspace', ['record' => $record])),
                ViewAction::make(),
                EditAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                    ForceDeleteBulkAction::make(),
                    RestoreBulkAction::make(),
                ]),
            ])
            ->defaultSort('created_at', 'desc')
            ->emptyStateHeading('Create your first API App')
            ->emptyStateDescription('An API App is the root container for all API routes, users, settings, media, devices, and dynamic data models. Start here to build your API.')
            ->emptyStateActions([
                CreateAction::make(),
            ]);
    }
}
