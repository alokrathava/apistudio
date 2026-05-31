<?php

namespace App\Filament\Resources\AppSettings\Tables;

use App\Models\AppSetting;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;

class AppSettingsTable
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

                TextColumn::make('label')
                    ->searchable()
                    ->placeholder('—'),

                TextColumn::make('type')
                    ->badge()
                    ->sortable(),

                TextColumn::make('group')
                    ->searchable()
                    ->placeholder('—')
                    ->sortable(),

                TextColumn::make('value')
                    ->label('Value')
                    ->placeholder('—')
                    ->limit(40)
                    ->formatStateUsing(fn (AppSetting $record): string => $record->is_encrypted ? '••••••••' : (is_array($record->value) ? json_encode($record->value) : (string) ($record->value ?? '')))
                    ->toggleable(),

                IconColumn::make('is_public')
                    ->label('Public')
                    ->boolean()
                    ->sortable(),

                IconColumn::make('is_encrypted')
                    ->label('Encrypted')
                    ->boolean()
                    ->sortable(),

                TextColumn::make('sort_order')
                    ->label('Order')
                    ->sortable()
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

                SelectFilter::make('group')
                    ->options(fn (): array => AppSetting::query()->whereNotNull('group')->distinct()->pluck('group', 'group')->toArray())
                    ->label('Group'),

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
            ->defaultSort('sort_order');
    }
}
