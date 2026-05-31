<?php

namespace App\Filament\Resources\MediaCollections;

use App\Filament\Resources\MediaCollections\Pages\CreateMediaCollection;
use App\Filament\Resources\MediaCollections\Pages\EditMediaCollection;
use App\Filament\Resources\MediaCollections\Pages\ListMediaCollections;
use App\Filament\Resources\MediaCollections\Schemas\MediaCollectionForm;
use App\Filament\Resources\MediaCollections\Tables\MediaCollectionsTable;
use App\Models\MediaCollection;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use UnitEnum;

class MediaCollectionResource extends Resource
{
    protected static ?string $model = MediaCollection::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedFolderOpen;

    protected static ?string $navigationLabel = 'Media Collections';

    protected static ?string $modelLabel = 'Media Collection';

    protected static ?string $pluralModelLabel = 'Media Collections';

    protected static string|UnitEnum|null $navigationGroup = 'Media';

    protected static ?int $navigationSort = 1;

    public static function form(Schema $schema): Schema
    {
        return MediaCollectionForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return MediaCollectionsTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListMediaCollections::route('/'),
            'create' => CreateMediaCollection::route('/create'),
            'edit' => EditMediaCollection::route('/{record}/edit'),
        ];
    }
}
