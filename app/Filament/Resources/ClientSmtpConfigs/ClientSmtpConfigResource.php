<?php

namespace App\Filament\Resources\ClientSmtpConfigs;

use App\Filament\Resources\ClientSmtpConfigs\Pages\CreateClientSmtpConfig;
use App\Filament\Resources\ClientSmtpConfigs\Pages\EditClientSmtpConfig;
use App\Filament\Resources\ClientSmtpConfigs\Pages\ListClientSmtpConfigs;
use App\Filament\Resources\ClientSmtpConfigs\Schemas\ClientSmtpConfigForm;
use App\Filament\Resources\ClientSmtpConfigs\Tables\ClientSmtpConfigsTable;
use App\Models\ClientSmtpConfig;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use UnitEnum;

class ClientSmtpConfigResource extends Resource
{
    protected static ?string $model = ClientSmtpConfig::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedEnvelope;

    protected static ?string $navigationLabel = 'Email Config';

    protected static ?string $modelLabel = 'Email Config';

    protected static ?string $pluralModelLabel = 'Email Configs';

    protected static string|UnitEnum|null $navigationGroup = 'SaaS / Clients';

    protected static ?int $navigationSort = 6;

    public static function form(Schema $schema): Schema
    {
        return ClientSmtpConfigForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return ClientSmtpConfigsTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListClientSmtpConfigs::route('/'),
            'create' => CreateClientSmtpConfig::route('/create'),
            'edit' => EditClientSmtpConfig::route('/{record}/edit'),
        ];
    }
}
