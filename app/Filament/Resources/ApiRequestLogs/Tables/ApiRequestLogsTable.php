<?php

namespace App\Filament\Resources\ApiRequestLogs\Tables;

use Filament\Actions\ViewAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class ApiRequestLogsTable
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

                TextColumn::make('user.name')
                    ->label('User')
                    ->searchable()
                    ->sortable()
                    ->placeholder('—'),

                TextColumn::make('method')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'GET' => 'info',
                        'POST' => 'success',
                        'PUT', 'PATCH' => 'warning',
                        'DELETE' => 'danger',
                        default => 'gray',
                    })
                    ->searchable()
                    ->sortable(),

                TextColumn::make('path')
                    ->searchable()
                    ->sortable()
                    ->fontFamily('mono')
                    ->limit(60),

                TextColumn::make('status_code')
                    ->label('Status')
                    ->badge()
                    ->color(fn (?int $state): string => self::statusColor($state))
                    ->searchable()
                    ->sortable()
                    ->placeholder('—'),

                TextColumn::make('duration_ms')
                    ->label('Duration')
                    ->suffix(' ms')
                    ->sortable()
                    ->placeholder('—'),

                TextColumn::make('created_at')
                    ->label('Time')
                    ->dateTime()
                    ->sortable(),
            ])
            ->searchable()
            ->filters([
                SelectFilter::make('studio_app_id')
                    ->label('App')
                    ->relationship('studioApp', 'name')
                    ->searchable()
                    ->preload(),

                SelectFilter::make('method')
                    ->options([
                        'GET' => 'GET',
                        'POST' => 'POST',
                        'PUT' => 'PUT',
                        'PATCH' => 'PATCH',
                        'DELETE' => 'DELETE',
                    ]),

                SelectFilter::make('status_family')
                    ->label('Status Family')
                    ->options([
                        '2xx' => '2xx Success',
                        '3xx' => '3xx Redirect',
                        '4xx' => '4xx Client Error',
                        '5xx' => '5xx Server Error',
                    ])
                    ->query(fn (Builder $query, array $data): Builder => match ($data['value'] ?? null) {
                        '2xx' => $query->whereBetween('status_code', [200, 299]),
                        '3xx' => $query->whereBetween('status_code', [300, 399]),
                        '4xx' => $query->whereBetween('status_code', [400, 499]),
                        '5xx' => $query->whereBetween('status_code', [500, 599]),
                        default => $query,
                    }),

                Filter::make('failed')
                    ->label('Failed requests only')
                    ->query(fn (Builder $query): Builder => $query->where('status_code', '>=', 400))
                    ->toggle(),

                Filter::make('today')
                    ->label('Today only')
                    ->query(fn (Builder $query): Builder => $query->whereDate('created_at', today()))
                    ->toggle(),
            ])
            ->recordAction('view')
            ->recordActions([
                ViewAction::make(),
            ])
            ->defaultSort('created_at', 'desc')
            ->emptyStateHeading('No API requests logged yet')
            ->emptyStateDescription('API requests will appear here after your app endpoints are called. Make sure the Observability feature is enabled for your app.');
    }

    private static function statusColor(?int $status): string
    {
        if ($status === null) {
            return 'gray';
        }

        return match (true) {
            $status >= 500 => 'danger',
            $status >= 400 => 'warning',
            $status >= 300 => 'info',
            $status >= 200 => 'success',
            default => 'gray',
        };
    }
}
