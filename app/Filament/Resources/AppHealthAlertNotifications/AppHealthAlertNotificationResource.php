<?php

namespace App\Filament\Resources\AppHealthAlertNotifications;

use App\Filament\Resources\AppHealthAlertNotifications\Pages\ListAppHealthAlertNotifications;
use App\Filament\Resources\AppHealthAlertNotifications\Pages\ViewAppHealthAlertNotification;
use App\Models\AppHealthAlertNotification;
use App\Models\StudioApp;
use BackedEnum;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use UnitEnum;

class AppHealthAlertNotificationResource extends Resource
{
    protected static ?string $model = AppHealthAlertNotification::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedEnvelope;

    protected static ?string $navigationLabel = 'Alert Notifications';

    protected static ?string $modelLabel = 'Alert Notification';

    protected static ?string $pluralModelLabel = 'Alert Notifications';

    protected static string|UnitEnum|null $navigationGroup = 'Observability';

    protected static ?int $navigationSort = 4;

    public static function infolist(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Notification Details')
                ->columns(2)
                ->schema([
                    TextEntry::make('studioApp.name')
                        ->label('API App')
                        ->placeholder('—'),

                    TextEntry::make('appHealthAlert.title')
                        ->label('Alert')
                        ->placeholder('Digest or no specific alert'),

                    TextEntry::make('channel')
                        ->badge()
                        ->color(fn (string $state): string => match ($state) {
                            'email' => 'info',
                            'webhook' => 'warning',
                            'internal' => 'gray',
                            default => 'gray',
                        }),

                    TextEntry::make('payload.notification_type')
                        ->label('Type')
                        ->badge()
                        ->default('alert')
                        ->color(fn (?string $state): string => match ($state) {
                            'digest' => 'success',
                            'alert' => 'info',
                            default => 'gray',
                        }),

                    TextEntry::make('recipient')
                        ->placeholder('—'),

                    TextEntry::make('status')
                        ->badge()
                        ->color(fn (string $state): string => match ($state) {
                            'sent' => 'success',
                            'pending' => 'info',
                            'failed' => 'danger',
                            'skipped' => 'gray',
                            default => 'gray',
                        }),

                    TextEntry::make('subject')
                        ->columnSpanFull()
                        ->placeholder('—'),

                    TextEntry::make('sent_at')
                        ->label('Sent At')
                        ->dateTime()
                        ->placeholder('—'),

                    TextEntry::make('failed_at')
                        ->label('Failed At')
                        ->dateTime()
                        ->placeholder('—'),

                    TextEntry::make('error_message')
                        ->label('Error / Skip Reason')
                        ->columnSpanFull()
                        ->placeholder('—'),

                    TextEntry::make('created_at')
                        ->label('Created At')
                        ->dateTime(),
                ]),

            Section::make('Payload')
                ->description('Sanitized delivery metadata. Does not contain secrets.')
                ->schema([
                    TextEntry::make('payload')
                        ->label('')
                        ->formatStateUsing(fn ($state): string => $state ? json_encode($state, JSON_PRETTY_PRINT) : '—')
                        ->fontFamily('mono')
                        ->columnSpanFull(),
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

                TextColumn::make('appHealthAlert.title')
                    ->label('Alert')
                    ->limit(40)
                    ->placeholder('—'),

                TextColumn::make('channel')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'email' => 'info',
                        'webhook' => 'warning',
                        'internal' => 'gray',
                        default => 'gray',
                    }),

                TextColumn::make('payload.notification_type')
                    ->label('Type')
                    ->badge()
                    ->default('alert')
                    ->color(fn (?string $state): string => match ($state) {
                        'digest' => 'success',
                        'alert' => 'info',
                        default => 'gray',
                    }),

                TextColumn::make('recipient')
                    ->limit(40)
                    ->placeholder('—'),

                TextColumn::make('status')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'sent' => 'success',
                        'pending' => 'info',
                        'failed' => 'danger',
                        'skipped' => 'gray',
                        default => 'gray',
                    })
                    ->sortable(),

                TextColumn::make('sent_at')
                    ->label('Sent At')
                    ->dateTime()
                    ->sortable()
                    ->placeholder('—'),

                TextColumn::make('failed_at')
                    ->label('Failed At')
                    ->dateTime()
                    ->sortable()
                    ->placeholder('—'),

                TextColumn::make('created_at')
                    ->label('Created')
                    ->dateTime()
                    ->sortable(),
            ])
            ->defaultSort('created_at', 'desc')
            ->filters([
                SelectFilter::make('studio_app_id')
                    ->label('API App')
                    ->options(StudioApp::pluck('name', 'id'))
                    ->searchable(),

                SelectFilter::make('channel')
                    ->options([
                        'email' => 'Email',
                        'webhook' => 'Webhook',
                        'internal' => 'Internal',
                    ]),

                SelectFilter::make('status')
                    ->options([
                        'pending' => 'Pending',
                        'sent' => 'Sent',
                        'failed' => 'Failed',
                        'skipped' => 'Skipped',
                    ]),

                Filter::make('digest')
                    ->label('Digest Only')
                    ->query(fn ($query) => $query->whereRaw("JSON_EXTRACT(payload, '$.notification_type') = 'digest'")),

                Filter::make('alert_only')
                    ->label('Alert Only (not digest)')
                    ->query(fn ($query) => $query->where(function ($q) {
                        $q->whereNull('payload')
                            ->orWhereRaw("JSON_EXTRACT(payload, '$.notification_type') != 'digest'")
                            ->orWhereRaw("JSON_EXTRACT(payload, '$.notification_type') IS NULL");
                    })),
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
            'index' => ListAppHealthAlertNotifications::route('/'),
            'view' => ViewAppHealthAlertNotification::route('/{record}'),
        ];
    }
}
