<?php

namespace App\Filament\Resources\DynamicFields;

use App\Filament\Resources\DynamicFields\Pages\CreateDynamicField;
use App\Filament\Resources\DynamicFields\Pages\EditDynamicField;
use App\Filament\Resources\DynamicFields\Pages\ListDynamicFields;
use App\Filament\Resources\DynamicFields\Pages\ViewDynamicField;
use App\Filament\Resources\DynamicFields\Schemas\DynamicFieldForm;
use App\Filament\Resources\DynamicFields\Tables\DynamicFieldsTable;
use App\Models\DynamicField;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use UnitEnum;

class DynamicFieldResource extends Resource
{
    protected static ?string $model = DynamicField::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedListBullet;

    protected static ?string $navigationLabel = 'Fields';

    protected static ?string $modelLabel = 'Field';

    protected static ?string $pluralModelLabel = 'Fields';

    protected static string|UnitEnum|null $navigationGroup = 'Dynamic API';

    protected static ?int $navigationSort = 2;

    public static function form(Schema $schema): Schema
    {
        return DynamicFieldForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return DynamicFieldsTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListDynamicFields::route('/'),
            'create' => CreateDynamicField::route('/create'),
            'view' => ViewDynamicField::route('/{record}'),
            'edit' => EditDynamicField::route('/{record}/edit'),
        ];
    }
}
