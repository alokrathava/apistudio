<?php

namespace App\Filament\Resources\DynamicFields\Tables;

use App\Enums\DynamicFieldType;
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

class DynamicFieldsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('dynamicEntity.name')
                    ->label('Entity')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('sort_order')
                    ->label('#')
                    ->sortable(),

                TextColumn::make('key')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('label')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('type')
                    ->badge()
                    ->sortable(),

                IconColumn::make('is_required')
                    ->label('Required')
                    ->boolean(),

                IconColumn::make('is_unique')
                    ->label('Unique')
                    ->boolean(),

                IconColumn::make('is_searchable')
                    ->label('Searchable')
                    ->boolean(),

                IconColumn::make('is_filterable')
                    ->label('Filterable')
                    ->boolean(),
            ])
            ->filters([
                SelectFilter::make('dynamic_entity_id')
                    ->label('Entity')
                    ->relationship('dynamicEntity', 'name')
                    ->searchable()
                    ->preload(),

                SelectFilter::make('type')
                    ->options(collect(DynamicFieldType::cases())->mapWithKeys(fn ($case) => [$case->value => $case->getLabel()])),

                TernaryFilter::make('is_required')->label('Required'),

                TernaryFilter::make('is_searchable')->label('Searchable'),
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
            ->defaultSort('sort_order')
            ->emptyStateHeading('No fields defined yet')
            ->emptyStateDescription('Fields define the schema, validation, and payload structure for a Data Model.')
            ->emptyStateActions([
                CreateAction::make(),
            ]);
    }
}
