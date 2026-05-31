<?php

namespace App\Filament\Resources\DynamicEntities\Tables;

use Filament\Actions\BulkActionGroup;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;

class DynamicEntitiesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('studioApp.name')
                    ->label('App')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('name')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('slug')
                    ->searchable()
                    ->sortable()
                    ->placeholder('—'),

                TextColumn::make('api_path')
                    ->label('API Path')
                    ->searchable()
                    ->sortable(),

                IconColumn::make('is_enabled')
                    ->label('Enabled')
                    ->boolean()
                    ->sortable(),

                IconColumn::make('is_public')
                    ->label('Public')
                    ->boolean()
                    ->sortable(),

                TextColumn::make('dynamicFields_count')
                    ->label('Fields')
                    ->counts('dynamicFields')
                    ->sortable(),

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

                TernaryFilter::make('is_enabled')
                    ->label('Enabled'),

                TernaryFilter::make('is_public')
                    ->label('Public'),
            ])
            ->recordActions([
                ViewAction::make(),
                EditAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ])
            ->defaultSort('created_at', 'desc')
            ->emptyStateHeading('Create your first Data Model')
            ->emptyStateDescription('Data Models define generated JSON-based CRUD APIs, e.g. /api/{app}/entities/visitors. Add fields after creating the model.')
            ->emptyStateActions([
                CreateAction::make(),
            ]);
    }
}
