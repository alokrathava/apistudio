<?php

namespace App\Filament\Resources\ClientAccounts;

use App\Filament\Resources\ClientAccounts\Pages\CreateClientAccount;
use App\Filament\Resources\ClientAccounts\Pages\EditClientAccount;
use App\Filament\Resources\ClientAccounts\Pages\ListClientAccounts;
use App\Filament\Resources\ClientAccounts\Pages\ViewClientAccount;
use App\Filament\Resources\ClientAccounts\RelationManagers\ClientDomainsRelationManager;
use App\Filament\Resources\ClientAccounts\RelationManagers\ClientSmtpConfigsRelationManager;
use App\Filament\Resources\ClientAccounts\RelationManagers\ClientSubscriptionsRelationManager;
use App\Filament\Resources\ClientAccounts\RelationManagers\ClientUserMembershipsRelationManager;
use App\Filament\Resources\ClientAccounts\RelationManagers\StudioAppsRelationManager;
use App\Filament\Resources\ClientAccounts\Schemas\ClientAccountForm;
use App\Filament\Resources\ClientAccounts\Tables\ClientAccountsTable;
use App\Models\ClientAccount;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use UnitEnum;

class ClientAccountResource extends Resource
{
    protected static ?string $model = ClientAccount::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBuildingOffice;

    protected static ?string $navigationLabel = 'Organizations';

    protected static ?string $modelLabel = 'Organization';

    protected static ?string $pluralModelLabel = 'Organizations';

    protected static string|UnitEnum|null $navigationGroup = 'SaaS / Clients';

    protected static ?int $navigationSort = 1;

    public static function form(Schema $schema): Schema
    {
        return ClientAccountForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return ClientAccountsTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [
            StudioAppsRelationManager::class,
            ClientUserMembershipsRelationManager::class,
            ClientSubscriptionsRelationManager::class,
            ClientDomainsRelationManager::class,
            ClientSmtpConfigsRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListClientAccounts::route('/'),
            'create' => CreateClientAccount::route('/create'),
            'view' => ViewClientAccount::route('/{record}'),
            'edit' => EditClientAccount::route('/{record}/edit'),
        ];
    }

    public static function getRecordRouteBindingEloquentQuery(): Builder
    {
        return parent::getRecordRouteBindingEloquentQuery()
            ->withoutGlobalScopes([
                SoftDeletingScope::class,
            ]);
    }
}
