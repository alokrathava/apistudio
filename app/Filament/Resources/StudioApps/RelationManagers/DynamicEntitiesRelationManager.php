<?php

namespace App\Filament\Resources\StudioApps\RelationManagers;

use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class DynamicEntitiesRelationManager extends RelationManager
{
    protected static string $relationship = 'dynamicEntities';

    public function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('name')->required()->maxLength(255),
            TextInput::make('slug')->required()->maxLength(255),
            TextInput::make('api_path')->label('API Path')->required()->maxLength(255),
            Toggle::make('is_enabled')->label('Enabled')->default(true),
            Toggle::make('is_public')->label('Public')->default(false),
        ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('name')
            ->columns([
                TextColumn::make('name')->searchable()->sortable(),
                TextColumn::make('api_path')->label('API Path')->sortable(),
                IconColumn::make('is_enabled')->label('Enabled')->boolean(),
                IconColumn::make('is_public')->label('Public')->boolean(),
                TextColumn::make('dynamicFields_count')->label('Fields')->counts('dynamicFields')->sortable(),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make(),
            ])
            ->toolbarActions([
                CreateAction::make(),
            ])
            ->defaultSort('created_at', 'desc');
    }
}
