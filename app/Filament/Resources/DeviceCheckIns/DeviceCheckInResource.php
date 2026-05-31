<?php

namespace App\Filament\Resources\DeviceCheckIns;

use App\Filament\Resources\DeviceCheckIns\Pages\ListDeviceCheckIns;
use App\Filament\Resources\DeviceCheckIns\Pages\ViewDeviceCheckIn;
use App\Filament\Resources\DeviceCheckIns\Tables\DeviceCheckInsTable;
use App\Models\DeviceCheckIn;
use BackedEnum;
use Filament\Infolists\Components\KeyValueEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use UnitEnum;

class DeviceCheckInResource extends Resource
{
    protected static ?string $model = DeviceCheckIn::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedArrowPathRoundedSquare;

    protected static ?string $navigationLabel = 'Device Check-ins';

    protected static ?string $modelLabel = 'Device Check-in';

    protected static ?string $pluralModelLabel = 'Device Check-ins';

    protected static string|UnitEnum|null $navigationGroup = 'Devices';

    protected static ?int $navigationSort = 3;

    public static function infolist(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Check-in Details')
                ->columns(2)
                ->schema([
                    TextEntry::make('studioApp.name')
                        ->label('App')
                        ->placeholder('—'),

                    TextEntry::make('device.uuid')
                        ->label('Device UUID')
                        ->fontFamily('mono')
                        ->placeholder('—'),

                    TextEntry::make('user.name')
                        ->label('User')
                        ->placeholder('—'),

                    TextEntry::make('status')
                        ->placeholder('—'),

                    TextEntry::make('battery_level')
                        ->label('Battery')
                        ->suffix('%')
                        ->placeholder('—'),

                    TextEntry::make('charging_status')
                        ->label('Charging')
                        ->placeholder('—'),

                    TextEntry::make('network_type')
                        ->label('Network')
                        ->placeholder('—'),

                    TextEntry::make('ip_address')
                        ->label('IP Address')
                        ->fontFamily('mono')
                        ->placeholder('—'),

                    TextEntry::make('app_version')
                        ->label('App Version')
                        ->placeholder('—'),

                    TextEntry::make('os_version')
                        ->label('OS Version')
                        ->placeholder('—'),

                    TextEntry::make('checked_in_at')
                        ->label('Checked In At')
                        ->dateTime(),
                ]),

            Section::make('Health')
                ->schema([
                    KeyValueEntry::make('health')
                        ->label('')
                        ->placeholder('No health data recorded.'),
                ])
                ->collapsible(),

            Section::make('Telemetry')
                ->schema([
                    KeyValueEntry::make('telemetry')
                        ->label('')
                        ->placeholder('No telemetry recorded.'),
                ])
                ->collapsible(),

            Section::make('Metadata')
                ->schema([
                    KeyValueEntry::make('metadata')
                        ->label('')
                        ->placeholder('No metadata recorded.'),
                ])
                ->collapsible(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return DeviceCheckInsTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListDeviceCheckIns::route('/'),
            'view' => ViewDeviceCheckIn::route('/{record}'),
        ];
    }
}
