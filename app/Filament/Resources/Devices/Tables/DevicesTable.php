<?php

namespace App\Filament\Resources\Devices\Tables;

use App\Enums\DeviceStatus;
use App\Enums\DeviceTrustLevel;
use App\Models\Device;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class DevicesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')
                    ->searchable()
                    ->sortable()
                    ->placeholder('—'),

                TextColumn::make('studioApp.name')
                    ->label('App')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('deviceType.name')
                    ->label('Type')
                    ->searchable()
                    ->sortable()
                    ->placeholder('—'),

                TextColumn::make('platform')
                    ->searchable()
                    ->sortable()
                    ->placeholder('—'),

                TextColumn::make('status')
                    ->badge()
                    ->sortable(),

                TextColumn::make('trust_level')
                    ->label('Trust')
                    ->badge()
                    ->sortable(),

                TextColumn::make('app_version')
                    ->label('Version')
                    ->sortable()
                    ->placeholder('—'),

                TextColumn::make('last_seen_at')
                    ->label('Last Seen')
                    ->dateTime()
                    ->sortable()
                    ->placeholder('Never'),

                TextColumn::make('revoked_at')
                    ->label('Revoked')
                    ->dateTime()
                    ->sortable()
                    ->placeholder('—')
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('studio_app_id')
                    ->label('App')
                    ->relationship('studioApp', 'name')
                    ->searchable()
                    ->preload(),

                SelectFilter::make('device_type_id')
                    ->label('Device Type')
                    ->relationship('deviceType', 'name')
                    ->searchable()
                    ->preload(),

                SelectFilter::make('status')
                    ->options(collect(DeviceStatus::cases())->mapWithKeys(fn ($case) => [$case->value => $case->getLabel()])),

                SelectFilter::make('trust_level')
                    ->label('Trust Level')
                    ->options(collect(DeviceTrustLevel::cases())->mapWithKeys(fn ($case) => [$case->value => $case->getLabel()])),

                SelectFilter::make('platform')
                    ->options([
                        'ios' => 'iOS',
                        'android' => 'Android',
                        'linux' => 'Linux',
                        'windows' => 'Windows',
                    ]),
            ])
            ->recordActions([
                ViewAction::make(),
                EditAction::make(),
                Action::make('revoke')
                    ->label('Revoke')
                    ->icon('heroicon-o-no-symbol')
                    ->color('danger')
                    ->requiresConfirmation()
                    ->visible(fn (Device $record): bool => ! $record->isRevoked())
                    ->action(fn (Device $record) => $record->revoke()),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ])
            ->defaultSort('created_at', 'desc')
            ->emptyStateHeading('No devices registered yet')
            ->emptyStateDescription('Devices register through /api/{app}/devices/register after a Device Type is configured. Make sure the Devices feature is enabled for your app.');
    }
}
