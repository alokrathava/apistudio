<?php

namespace App\Filament\Resources\ClientDomains;

use App\Filament\Resources\ClientDomains\Pages\CreateClientDomain;
use App\Filament\Resources\ClientDomains\Pages\EditClientDomain;
use App\Filament\Resources\ClientDomains\Pages\ListClientDomains;
use App\Filament\Resources\ClientDomains\Schemas\ClientDomainForm;
use App\Filament\Resources\ClientDomains\Tables\ClientDomainsTable;
use App\Models\ClientDomain;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use UnitEnum;

class ClientDomainResource extends Resource
{
    protected static ?string $model = ClientDomain::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedGlobeAlt;

    protected static ?string $navigationLabel = 'Domains';

    protected static ?string $modelLabel = 'Domain';

    protected static ?string $pluralModelLabel = 'Domains';

    protected static string|UnitEnum|null $navigationGroup = 'SaaS / Clients';

    protected static ?int $navigationSort = 5;

    public static function form(Schema $schema): Schema
    {
        return ClientDomainForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return ClientDomainsTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListClientDomains::route('/'),
            'create' => CreateClientDomain::route('/create'),
            'edit' => EditClientDomain::route('/{record}/edit'),
        ];
    }
}
