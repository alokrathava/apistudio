<?php

namespace App\Filament\Resources\AppKeys;

use App\Filament\Resources\AppKeys\Pages\CreateAppKey;
use App\Filament\Resources\AppKeys\Pages\ListAppKeys;
use App\Filament\Resources\AppKeys\Pages\ViewAppKey;
use App\Filament\Resources\AppKeys\Schemas\AppKeyForm;
use App\Filament\Resources\AppKeys\Tables\AppKeysTable;
use App\Models\AppKey;
use BackedEnum;
use Filament\Infolists\Components\IconEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use UnitEnum;

class AppKeyResource extends Resource
{
    protected static ?string $model = AppKey::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedKey;

    protected static ?string $navigationLabel = 'API Keys';

    protected static ?string $modelLabel = 'API Key';

    protected static ?string $pluralModelLabel = 'API Keys';

    protected static string|UnitEnum|null $navigationGroup = 'API Apps';

    protected static ?int $navigationSort = 3;

    public static function form(Schema $schema): Schema
    {
        return AppKeyForm::configure($schema);
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Key Details')
                ->columns(2)
                ->schema([
                    TextEntry::make('studioApp.name')
                        ->label('API App'),

                    TextEntry::make('name'),

                    TextEntry::make('key_prefix')
                        ->label('Key Prefix')
                        ->copyable()
                        ->fontFamily('mono'),

                    TextEntry::make('abilities')
                        ->badge()
                        ->separator(',')
                        ->placeholder('No abilities defined'),

                    TextEntry::make('expires_at')
                        ->label('Expires At')
                        ->dateTime()
                        ->placeholder('Never expires'),

                    TextEntry::make('last_used_at')
                        ->label('Last Used At')
                        ->dateTime()
                        ->placeholder('Never used'),
                ]),

            Section::make('Status')
                ->columns(2)
                ->schema([
                    IconEntry::make('is_active_icon')
                        ->label('Active')
                        ->state(fn (AppKey $record): bool => $record->isActive())
                        ->boolean(),

                    TextEntry::make('revoked_at')
                        ->label('Revoked At')
                        ->dateTime()
                        ->placeholder('Not revoked')
                        ->color(fn (AppKey $record): string => $record->isRevoked() ? 'danger' : 'success'),

                    TextEntry::make('created_at')
                        ->label('Created At')
                        ->dateTime(),

                    TextEntry::make('updated_at')
                        ->label('Updated At')
                        ->dateTime(),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return AppKeysTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListAppKeys::route('/'),
            'create' => CreateAppKey::route('/create'),
            'view' => ViewAppKey::route('/{record}'),
        ];
    }
}
