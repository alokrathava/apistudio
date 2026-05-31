<?php

namespace App\Filament\Resources\DeviceTypes\Tables;

use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;

class DeviceTypesTable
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

                SelectFilter::make('category')
                    ->options([
                        'mobile' => 'Mobile',
                        'tablet' => 'Tablet',
                        'robot' => 'Robot',
                        'kiosk' => 'Kiosk',
                        'sensor' => 'Sensor',
                        'gateway' => 'Gateway',
                        'wearable' => 'Wearable',
                        'unknown' => 'Unknown',
                    ]),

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
            ])
            ->defaultSort('created_at', 'desc');
    }
}
