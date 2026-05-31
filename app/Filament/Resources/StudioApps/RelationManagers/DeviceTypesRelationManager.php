<?php

namespace App\Filament\Resources\StudioApps\RelationManagers;

use App\Enums\DeviceCategory;
use Filament\Actions\BulkActionGroup;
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

class DeviceTypesRelationManager extends RelationManager
{
    protected static string $relationship = 'deviceTypes';

    public function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('key')
                ->required()
                ->maxLength(100)
                ->alphaDash(),

            TextInput::make('name')
                ->required()
                ->maxLength(255),

            Select::make('category')
                ->options(collect(DeviceCategory::cases())->mapWithKeys(fn ($case) => [$case->value => $case->getLabel()]))
                ->nullable(),

            Textarea::make('description')
                ->nullable()
                ->columnSpanFull(),

            Toggle::make('is_enabled')
                ->label('Enabled')
                ->default(true),
        ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('name')
            ->columns([
                TextColumn::make('key')
                    ->searchable()
                    ->sortable()
                    ->fontFamily('mono'),

                TextColumn::make('name')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('category')
                    ->badge()
                    ->sortable()
                    ->placeholder('—'),

                TextColumn::make('devices_count')
                    ->label('Devices')
                    ->counts('devices')
                    ->sortable(),

                IconColumn::make('is_enabled')
                    ->label('Enabled')
                    ->boolean()
                    ->sortable(),
            ])
            ->filters([
                TernaryFilter::make('is_enabled')
                    ->label('Enabled')
                    ->trueLabel('Enabled only')
                    ->falseLabel('Disabled only'),
            ])
            ->recordActions([
                EditAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
