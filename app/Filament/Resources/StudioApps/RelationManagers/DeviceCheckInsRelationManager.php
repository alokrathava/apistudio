<?php

namespace App\Filament\Resources\StudioApps\RelationManagers;

use Filament\Actions\ViewAction;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class DeviceCheckInsRelationManager extends RelationManager
{
    protected static string $relationship = 'deviceCheckIns';

    public function isReadOnly(): bool
    {
        return true;
    }

    public function form(Schema $schema): Schema
    {
        return $schema->components([]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('id')
            ->columns([
                TextColumn::make('device.name')
                    ->label('Device')
                    ->searchable()
                    ->sortable()
                    ->placeholder('—'),

                TextColumn::make('user.name')
                    ->label('User')
                    ->searchable()
                    ->sortable()
                    ->placeholder('—'),

                TextColumn::make('status')
                    ->sortable()
                    ->placeholder('—'),

                TextColumn::make('battery_level')
                    ->label('Battery')
                    ->suffix('%')
                    ->sortable()
                    ->placeholder('—'),

                TextColumn::make('network_type')
                    ->label('Network')
                    ->sortable()
                    ->placeholder('—'),

                TextColumn::make('checked_in_at')
                    ->label('Checked In')
                    ->dateTime()
                    ->sortable(),
            ])
            ->recordActions([
                ViewAction::make(),
            ])
            ->defaultSort('checked_in_at', 'desc');
    }
}
