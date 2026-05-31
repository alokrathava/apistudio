<?php

namespace App\Filament\Resources\ClientSubscriptions;

use App\Filament\Resources\ClientSubscriptions\Pages\CreateClientSubscription;
use App\Filament\Resources\ClientSubscriptions\Pages\EditClientSubscription;
use App\Filament\Resources\ClientSubscriptions\Pages\ListClientSubscriptions;
use App\Filament\Resources\ClientSubscriptions\Schemas\ClientSubscriptionForm;
use App\Filament\Resources\ClientSubscriptions\Tables\ClientSubscriptionsTable;
use App\Models\ClientSubscription;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use UnitEnum;

class ClientSubscriptionResource extends Resource
{
    protected static ?string $model = ClientSubscription::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCreditCard;

    protected static ?string $navigationLabel = 'Subscriptions';

    protected static ?string $modelLabel = 'Subscription';

    protected static ?string $pluralModelLabel = 'Subscriptions';

    protected static string|UnitEnum|null $navigationGroup = 'SaaS / Clients';

    protected static ?int $navigationSort = 4;

    public static function form(Schema $schema): Schema
    {
        return ClientSubscriptionForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return ClientSubscriptionsTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListClientSubscriptions::route('/'),
            'create' => CreateClientSubscription::route('/create'),
            'edit' => EditClientSubscription::route('/{record}/edit'),
        ];
    }
}
