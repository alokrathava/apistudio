<?php

namespace App\Filament\Resources\ClientUserMemberships;

use App\Filament\Resources\ClientUserMemberships\Pages\CreateClientUserMembership;
use App\Filament\Resources\ClientUserMemberships\Pages\EditClientUserMembership;
use App\Filament\Resources\ClientUserMemberships\Pages\ListClientUserMemberships;
use App\Filament\Resources\ClientUserMemberships\Schemas\ClientUserMembershipForm;
use App\Filament\Resources\ClientUserMemberships\Tables\ClientUserMembershipsTable;
use App\Models\ClientUserMembership;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use UnitEnum;

class ClientUserMembershipResource extends Resource
{
    protected static ?string $model = ClientUserMembership::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUsers;

    protected static ?string $navigationLabel = 'Org Members';

    protected static ?string $modelLabel = 'Org Member';

    protected static ?string $pluralModelLabel = 'Org Members';

    protected static string|UnitEnum|null $navigationGroup = 'SaaS / Clients';

    protected static ?int $navigationSort = 2;

    public static function form(Schema $schema): Schema
    {
        return ClientUserMembershipForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return ClientUserMembershipsTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListClientUserMemberships::route('/'),
            'create' => CreateClientUserMembership::route('/create'),
            'edit' => EditClientUserMembership::route('/{record}/edit'),
        ];
    }
}
