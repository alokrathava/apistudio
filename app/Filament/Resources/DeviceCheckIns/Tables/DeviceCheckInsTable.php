<?php

namespace App\Filament\Resources\DeviceCheckIns\Tables;

use Filament\Actions\ViewAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class DeviceCheckInsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('studioApp.name')
                    ->label('App')
                    ->searchable()
                    ->sortable()
                    ->placeholder('—'),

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
                    ->searchable()
                    ->sortable()
                    ->placeholder('—'),

                TextColumn::make('battery_level')
                    ->label('Battery')
                    ->suffix('%')
                    ->sortable()
                    ->placeholder('—'),

                TextColumn::make('charging_status')
                    ->label('Charging')
                    ->sortable()
                    ->placeholder('—'),

                TextColumn::make('network_type')
                    ->label('Network')
                    ->sortable()
                    ->placeholder('—'),

                TextColumn::make('ip_address')
                    ->label('IP')
                    ->fontFamily('mono')
                    ->placeholder('—'),

                TextColumn::make('app_version')
                    ->label('Version')
                    ->sortable()
                    ->placeholder('—'),

                TextColumn::make('checked_in_at')
                    ->label('Checked In')
                    ->dateTime()
                    ->sortable(),
            ])
            ->filters([
                SelectFilter::make('studio_app_id')
                    ->label('App')
                    ->relationship('studioApp', 'name')
                    ->searchable()
                    ->preload(),

                SelectFilter::make('device_id')
                    ->label('Device')
                    ->relationship('device', 'name')
                    ->searchable()
                    ->preload(),

                SelectFilter::make('status')
                    ->options([
                        'ok' => 'OK',
                        'warning' => 'Warning',
                        'error' => 'Error',
                    ]),

                Filter::make('low_battery')
                    ->label('Low battery (≤ 20%)')
                    ->query(fn (Builder $query): Builder => $query->where('battery_level', '<=', 20)->whereNotNull('battery_level'))
                    ->toggle(),

                Filter::make('today')
                    ->label('Today only')
                    ->query(fn (Builder $query): Builder => $query->whereDate('checked_in_at', today()))
                    ->toggle(),
            ])
            ->recordAction('view')
            ->recordActions([
                ViewAction::make(),
            ])
            ->defaultSort('checked_in_at', 'desc')
            ->emptyStateHeading('No device check-ins yet')
            ->emptyStateDescription('Device check-ins are read-only health and status reports sent by registered devices.');
    }
}
