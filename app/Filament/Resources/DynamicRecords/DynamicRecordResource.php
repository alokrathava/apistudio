<?php

namespace App\Filament\Resources\DynamicRecords;

use App\Filament\Resources\DynamicRecords\Pages\CreateDynamicRecord;
use App\Filament\Resources\DynamicRecords\Pages\EditDynamicRecord;
use App\Filament\Resources\DynamicRecords\Pages\ListDynamicRecords;
use App\Filament\Resources\DynamicRecords\Pages\ViewDynamicRecord;
use App\Filament\Resources\DynamicRecords\Schemas\DynamicRecordForm;
use App\Filament\Resources\DynamicRecords\Tables\DynamicRecordsTable;
use App\Models\DynamicRecord;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use UnitEnum;

class DynamicRecordResource extends Resource
{
    protected static ?string $model = DynamicRecord::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedDocumentText;

    protected static ?string $navigationLabel = 'Data Records';

    protected static ?string $modelLabel = 'Data Record';

    protected static ?string $pluralModelLabel = 'Data Records';

    protected static string|UnitEnum|null $navigationGroup = 'Dynamic API';

    protected static ?int $navigationSort = 3;

    public static function form(Schema $schema): Schema
    {
        return DynamicRecordForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return DynamicRecordsTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListDynamicRecords::route('/'),
            'create' => CreateDynamicRecord::route('/create'),
            'view' => ViewDynamicRecord::route('/{record}'),
            'edit' => EditDynamicRecord::route('/{record}/edit'),
        ];
    }
}
