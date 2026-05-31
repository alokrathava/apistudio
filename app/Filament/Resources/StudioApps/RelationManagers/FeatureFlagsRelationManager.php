<?php

namespace App\Filament\Resources\StudioApps\RelationManagers;

use App\Models\FeatureFlag;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;

class FeatureFlagsRelationManager extends RelationManager
{
    protected static string $relationship = 'featureFlags';

    public function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('key')
                ->required()
                ->maxLength(255)
                ->alphaDash(),

            TextInput::make('name')
                ->required()
                ->maxLength(255),

            TextInput::make('rollout_percentage')
                ->numeric()
                ->nullable()
                ->minValue(0)
                ->maxValue(100)
                ->suffix('%'),

            DateTimePicker::make('starts_at')
                ->nullable()
                ->label('Starts At'),

            DateTimePicker::make('ends_at')
                ->nullable()
                ->label('Ends At'),

            Textarea::make('description')
                ->nullable()
                ->columnSpanFull(),

            Textarea::make('conditions')
                ->nullable()
                ->columnSpanFull(),

            Toggle::make('is_enabled')
                ->label('Enabled'),

            Toggle::make('is_public')
                ->label('Public'),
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

                TextColumn::make('name')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('status_badge')
                    ->label('Status')
                    ->badge()
                    ->state(fn (FeatureFlag $record): string => self::resolveStatus($record))
                    ->color(fn (FeatureFlag $record): string => self::resolveStatusColor($record)),

                IconColumn::make('is_enabled')
                    ->label('Enabled')
                    ->boolean(),

                IconColumn::make('is_public')
                    ->label('Public')
                    ->boolean(),

                TextColumn::make('rollout_percentage')
                    ->label('Rollout')
                    ->suffix('%')
                    ->placeholder('—'),
            ])
            ->filters([
                TernaryFilter::make('is_enabled')
                    ->label('Enabled')
                    ->trueLabel('Enabled only')
                    ->falseLabel('Disabled only'),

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
            ->defaultSort('created_at', 'desc');
    }

    private static function resolveStatus(FeatureFlag $record): string
    {
        if (! $record->is_enabled) {
            return 'Disabled';
        }

        $now = now();

        if ($record->ends_at !== null && $now->isAfter($record->ends_at)) {
            return 'Expired';
        }

        if ($record->starts_at !== null && $now->isBefore($record->starts_at)) {
            return 'Scheduled';
        }

        return 'Active';
    }

    private static function resolveStatusColor(FeatureFlag $record): string
    {
        return match (self::resolveStatus($record)) {
            'Active' => 'success',
            'Scheduled' => 'warning',
            'Expired' => 'gray',
            default => 'danger',
        };
    }
}
