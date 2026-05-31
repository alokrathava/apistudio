<?php

namespace App\Filament\Resources\DynamicEntities;

use App\Filament\Resources\DynamicEntities\Pages\CreateDynamicEntity;
use App\Filament\Resources\DynamicEntities\Pages\EditDynamicEntity;
use App\Filament\Resources\DynamicEntities\Pages\ListDynamicEntities;
use App\Filament\Resources\DynamicEntities\Pages\ViewDynamicEntity;
use App\Filament\Resources\DynamicEntities\RelationManagers\DynamicFieldsRelationManager;
use App\Filament\Resources\DynamicEntities\Schemas\DynamicEntityForm;
use App\Filament\Resources\DynamicEntities\Tables\DynamicEntitiesTable;
use App\Models\DynamicEntity;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use UnitEnum;

class DynamicEntityResource extends Resource
{
    protected static ?string $model = DynamicEntity::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedTableCells;

    protected static ?string $navigationLabel = 'Data Models';

    protected static ?string $modelLabel = 'Data Model';

    protected static ?string $pluralModelLabel = 'Data Models';

    protected static string|UnitEnum|null $navigationGroup = 'Dynamic API';

    protected static ?int $navigationSort = 1;

    public static function form(Schema $schema): Schema
    {
        return DynamicEntityForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return DynamicEntitiesTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [
            DynamicFieldsRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListDynamicEntities::route('/'),
            'create' => CreateDynamicEntity::route('/create'),
            'view' => ViewDynamicEntity::route('/{record}'),
            'edit' => EditDynamicEntity::route('/{record}/edit'),
        ];
    }
}
