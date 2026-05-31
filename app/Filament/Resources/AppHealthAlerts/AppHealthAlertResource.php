<?php

namespace App\Filament\Resources\AppHealthAlerts;

use App\Filament\Resources\AppHealthAlerts\Pages\ListAppHealthAlerts;
use App\Filament\Resources\AppHealthAlerts\Pages\ViewAppHealthAlert;
use App\Models\AppHealthAlert;
use App\Models\StudioApp;
use App\Models\User;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Infolists\Components\KeyValueEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use UnitEnum;

class AppHealthAlertResource extends Resource
{
    protected static ?string $model = AppHealthAlert::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBellAlert;

    protected static ?string $navigationLabel = 'Health Alerts';

    protected static ?string $modelLabel = 'Health Alert';

    protected static ?string $pluralModelLabel = 'Health Alerts';

    protected static string|UnitEnum|null $navigationGroup = 'Observability';

    protected static ?int $navigationSort = 3;

    public static function infolist(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Alert Details')
                ->columns(2)
                ->schema([
                    TextEntry::make('studioApp.name')
                        ->label('API App')
                        ->placeholder('—'),

                    TextEntry::make('level')
                        ->badge()
                        ->color(fn (string $state): string => match ($state) {
                            'critical' => 'danger',
                            'warning' => 'warning',
                            default => 'gray',
                        }),

                    TextEntry::make('status')
                        ->badge()
                        ->color(fn (string $state): string => match ($state) {
                            'open' => 'danger',
                            'acknowledged' => 'warning',
                            'resolved' => 'success',
                            default => 'gray',
                        }),

                    TextEntry::make('type')
                        ->formatStateUsing(fn (string $state): string => ucwords(str_replace('_', ' ', $state))),

                    TextEntry::make('title')
                        ->columnSpanFull(),

                    TextEntry::make('message')
                        ->columnSpanFull()
                        ->placeholder('—'),

                    TextEntry::make('triggered_at')
                        ->label('Triggered At')
                        ->dateTime(),

                    TextEntry::make('acknowledgedBy.name')
                        ->label('Acknowledged By')
                        ->placeholder('—'),

                    TextEntry::make('acknowledged_at')
                        ->label('Acknowledged At')
                        ->dateTime()
                        ->placeholder('—'),

                    TextEntry::make('resolvedBy.name')
                        ->label('Resolved By')
                        ->placeholder('—'),

                    TextEntry::make('resolved_at')
                        ->label('Resolved At')
                        ->dateTime()
                        ->placeholder('—'),
                ]),

            Section::make('Metrics Snapshot')
                ->schema([
                    KeyValueEntry::make('metrics')
                        ->label('')
                        ->placeholder('No metrics recorded.'),
                ])
                ->collapsible(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('studioApp.name')
                    ->label('API App')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('level')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'critical' => 'danger',
                        'warning' => 'warning',
                        default => 'gray',
                    })
                    ->sortable(),

                TextColumn::make('status')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'open' => 'danger',
                        'acknowledged' => 'warning',
                        'resolved' => 'success',
                        default => 'gray',
                    })
                    ->sortable(),

                TextColumn::make('type')
                    ->formatStateUsing(fn (string $state): string => ucwords(str_replace('_', ' ', $state)))
                    ->sortable(),

                TextColumn::make('title')
                    ->limit(60)
                    ->searchable(),

                TextColumn::make('triggered_at')
                    ->label('Triggered')
                    ->dateTime()
                    ->sortable(),

                TextColumn::make('acknowledged_at')
                    ->label('Acknowledged')
                    ->dateTime()
                    ->sortable()
                    ->placeholder('—'),

                TextColumn::make('resolved_at')
                    ->label('Resolved')
                    ->dateTime()
                    ->sortable()
                    ->placeholder('—'),
            ])
            ->defaultSort('triggered_at', 'desc')
            ->filters([
                SelectFilter::make('studio_app_id')
                    ->label('API App')
                    ->options(StudioApp::pluck('name', 'id'))
                    ->searchable(),

                SelectFilter::make('level')
                    ->options([
                        'warning' => 'Warning',
                        'critical' => 'Critical',
                    ]),

                SelectFilter::make('status')
                    ->options([
                        'open' => 'Open',
                        'acknowledged' => 'Acknowledged',
                        'resolved' => 'Resolved',
                    ]),

                SelectFilter::make('type')
                    ->options([
                        'high_error_rate' => 'High Error Rate',
                        'high_5xx_rate' => 'High 5xx Rate',
                        'slow_response_time' => 'Slow Response Time',
                        'critical_error_detected' => 'Critical Error Detected',
                        'no_traffic' => 'No Traffic',
                        'custom' => 'Custom',
                    ]),
            ])
            ->recordActions([
                Action::make('acknowledge')
                    ->label('Acknowledge')
                    ->icon('heroicon-o-check-circle')
                    ->color('warning')
                    ->requiresConfirmation()
                    ->visible(fn (AppHealthAlert $record): bool => $record->isOpen())
                    ->authorize(fn (): bool => auth()->user()?->can('update:app_health_alert') ?? false)
                    ->action(function (AppHealthAlert $record): void {
                        /** @var User $user */
                        $user = auth()->user();
                        $record->acknowledge($user);
                    }),

                Action::make('resolve')
                    ->label('Resolve')
                    ->icon('heroicon-o-check-badge')
                    ->color('success')
                    ->requiresConfirmation()
                    ->visible(fn (AppHealthAlert $record): bool => ! $record->isResolved())
                    ->authorize(fn (): bool => auth()->user()?->can('update:app_health_alert') ?? false)
                    ->action(function (AppHealthAlert $record): void {
                        /** @var User $user */
                        $user = auth()->user();
                        $record->resolve($user);
                    }),
            ])
            ->paginated([25, 50, 100]);
    }

    public static function getRelations(): array
    {
        return [];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListAppHealthAlerts::route('/'),
            'view' => ViewAppHealthAlert::route('/{record}'),
        ];
    }
}
