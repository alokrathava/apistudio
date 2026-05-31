<?php

namespace App\Filament\Resources\StudioApps\RelationManagers;

use App\Models\AppSetting;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;

class AppSettingsRelationManager extends RelationManager
{
    protected static string $relationship = 'appSettings';

    public function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('key')
                ->required()
                ->maxLength(255)
                ->alphaDash(),

            TextInput::make('label')
                ->nullable()
                ->maxLength(255),

            Select::make('type')
                ->options([
                    'string' => 'String',
                    'integer' => 'Integer',
                    'boolean' => 'Boolean',
                    'float' => 'Float',
                    'json' => 'JSON',
                    'array' => 'Array',
                    'url' => 'URL',
                    'email' => 'Email',
                ])
                ->default('string')
                ->required(),

            TextInput::make('group')
                ->nullable()
                ->maxLength(255),

            TextInput::make('sort_order')
                ->numeric()
                ->default(0),

            Textarea::make('description')
                ->nullable()
                ->columnSpanFull(),

            Textarea::make('value')
                ->nullable()
                ->columnSpanFull(),

            Toggle::make('is_public')
                ->label('Public'),

            Toggle::make('is_encrypted')
                ->label('Encrypted'),
        ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('key')
            ->columns([
                TextColumn::make('key')
                    ->searchable()
                    ->sortable()
                    ->fontFamily('mono'),

                TextColumn::make('label')
                    ->placeholder('—'),

                TextColumn::make('type')
                    ->badge()
                    ->sortable(),

                TextColumn::make('group')
                    ->placeholder('—')
                    ->sortable(),

                TextColumn::make('value')
                    ->label('Value')
                    ->placeholder('—')
                    ->limit(30)
                    ->formatStateUsing(fn (AppSetting $record): string => $record->is_encrypted ? '••••••••' : (is_array($record->value) ? json_encode($record->value) : (string) ($record->value ?? ''))),

                IconColumn::make('is_public')
                    ->label('Public')
                    ->boolean(),

                IconColumn::make('is_encrypted')
                    ->label('Encrypted')
                    ->boolean(),
            ])
            ->filters([
                TernaryFilter::make('is_public')
                    ->label('Visibility')
                    ->trueLabel('Public only')
                    ->falseLabel('Private only'),
            ])
            ->headerActions([
                CreateAction::make(),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ])
            ->defaultSort('sort_order');
    }
}
