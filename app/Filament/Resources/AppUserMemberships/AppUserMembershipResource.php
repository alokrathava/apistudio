<?php

namespace App\Filament\Resources\AppUserMemberships;

use App\Filament\Resources\AppUserMemberships\Pages\CreateAppUserMembership;
use App\Filament\Resources\AppUserMemberships\Pages\EditAppUserMembership;
use App\Filament\Resources\AppUserMemberships\Pages\ListAppUserMemberships;
use App\Filament\Resources\AppUserMemberships\Schemas\AppUserMembershipForm;
use App\Filament\Resources\AppUserMemberships\Tables\AppUserMembershipsTable;
use App\Models\AppUserMembership;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use UnitEnum;

class AppUserMembershipResource extends Resource
{
    protected static ?string $model = AppUserMembership::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUserGroup;

    protected static ?string $navigationLabel = 'App Access';

    protected static ?string $modelLabel = 'App Access';

    protected static ?string $pluralModelLabel = 'App Access';

    protected static string|UnitEnum|null $navigationGroup = 'Access';

    protected static ?int $navigationSort = 2;

    public static function form(Schema $schema): Schema
    {
        return AppUserMembershipForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return AppUserMembershipsTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [
            //
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListAppUserMemberships::route('/'),
            'create' => CreateAppUserMembership::route('/create'),
            'edit' => EditAppUserMembership::route('/{record}/edit'),
        ];
    }
}
