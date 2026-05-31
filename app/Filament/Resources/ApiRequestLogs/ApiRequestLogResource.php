<?php

namespace App\Filament\Resources\ApiRequestLogs;

use App\Filament\Resources\ApiRequestLogs\Pages\ListApiRequestLogs;
use App\Filament\Resources\ApiRequestLogs\Pages\ViewApiRequestLog;
use App\Filament\Resources\ApiRequestLogs\Tables\ApiRequestLogsTable;
use App\Models\ApiRequestLog;
use BackedEnum;
use Filament\Infolists\Components\KeyValueEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use UnitEnum;

class ApiRequestLogResource extends Resource
{
    protected static ?string $model = ApiRequestLog::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedChartBar;

    protected static ?string $navigationLabel = 'API Logs';

    protected static ?string $modelLabel = 'API Log';

    protected static ?string $pluralModelLabel = 'API Logs';

    protected static string|UnitEnum|null $navigationGroup = 'Observability';

    protected static ?int $navigationSort = 1;

    public static function infolist(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Request Details')
                ->columns(2)
                ->schema([
                    TextEntry::make('studioApp.name')
                        ->label('App')
                        ->placeholder('—'),

                    TextEntry::make('user.name')
                        ->label('User')
                        ->placeholder('—'),

                    TextEntry::make('method')
                        ->badge()
                        ->color(fn (string $state): string => match ($state) {
                            'GET' => 'info',
                            'POST' => 'success',
                            'PUT', 'PATCH' => 'warning',
                            'DELETE' => 'danger',
                            default => 'gray',
                        }),

                    TextEntry::make('path')
                        ->fontFamily('mono'),

                    TextEntry::make('route_name')
                        ->label('Route Name')
                        ->fontFamily('mono')
                        ->placeholder('—'),

                    TextEntry::make('status_code')
                        ->label('Status Code')
                        ->badge()
                        ->color(fn (?int $state): string => match (true) {
                            $state === null => 'gray',
                            $state >= 500 => 'danger',
                            $state >= 400 => 'warning',
                            $state >= 300 => 'info',
                            default => 'success',
                        })
                        ->placeholder('—'),

                    TextEntry::make('duration_ms')
                        ->label('Duration')
                        ->suffix(' ms')
                        ->placeholder('—'),

                    TextEntry::make('ip_address')
                        ->label('IP Address')
                        ->fontFamily('mono')
                        ->placeholder('—'),

                    TextEntry::make('user_agent')
                        ->label('User Agent')
                        ->columnSpanFull()
                        ->placeholder('—'),

                    TextEntry::make('error_message')
                        ->label('Error Message')
                        ->columnSpanFull()
                        ->color('danger')
                        ->placeholder('—'),

                    TextEntry::make('created_at')
                        ->label('Logged At')
                        ->dateTime(),
                ]),

            Section::make('Request Payload')
                ->schema([
                    KeyValueEntry::make('request_payload')
                        ->label('')
                        ->placeholder('No payload recorded.'),
                ])
                ->collapsible(),

            Section::make('Response Payload')
                ->schema([
                    KeyValueEntry::make('response_payload')
                        ->label('')
                        ->placeholder('No payload recorded.'),
                ])
                ->collapsible(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return ApiRequestLogsTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListApiRequestLogs::route('/'),
            'view' => ViewApiRequestLog::route('/{record}'),
        ];
    }
}
