<?php

namespace App\Filament\Resources\StudioApps;

use App\Filament\Resources\StudioApps\Pages\AppWorkspace;
use App\Filament\Resources\StudioApps\Pages\CreateStudioApp;
use App\Filament\Resources\StudioApps\Pages\DataModelBuilder;
use App\Filament\Resources\StudioApps\Pages\EditStudioApp;
use App\Filament\Resources\StudioApps\Pages\ListStudioApps;
use App\Filament\Resources\StudioApps\Pages\ViewStudioApp;
use App\Filament\Resources\StudioApps\RelationManagers\AppKeysRelationManager;
use App\Filament\Resources\StudioApps\RelationManagers\AppModulesRelationManager;
use App\Filament\Resources\StudioApps\RelationManagers\AppSettingsRelationManager;
use App\Filament\Resources\StudioApps\RelationManagers\AppUserMembershipsRelationManager;
use App\Filament\Resources\StudioApps\RelationManagers\DeviceCheckInsRelationManager;
use App\Filament\Resources\StudioApps\RelationManagers\DevicesRelationManager;
use App\Filament\Resources\StudioApps\RelationManagers\DeviceTypesRelationManager;
use App\Filament\Resources\StudioApps\RelationManagers\DynamicEntitiesRelationManager;
use App\Filament\Resources\StudioApps\RelationManagers\DynamicRecordsRelationManager;
use App\Filament\Resources\StudioApps\RelationManagers\FeatureFlagsRelationManager;
use App\Filament\Resources\StudioApps\RelationManagers\MediaCollectionsRelationManager;
use App\Filament\Resources\StudioApps\RelationManagers\MediaItemsRelationManager;
use App\Filament\Resources\StudioApps\Schemas\StudioAppForm;
use App\Filament\Resources\StudioApps\Tables\StudioAppsTable;
use App\Models\StudioApp;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use UnitEnum;

class StudioAppResource extends Resource
{
    protected static ?string $model = StudioApp::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBuildingOffice2;

    protected static ?string $navigationLabel = 'API Apps';

    protected static ?string $modelLabel = 'API App';

    protected static ?string $pluralModelLabel = 'API Apps';

    protected static string|UnitEnum|null $navigationGroup = 'API Apps';

    protected static ?int $navigationSort = 1;

    public static function form(Schema $schema): Schema
    {
        return StudioAppForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return StudioAppsTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [
            AppModulesRelationManager::class,
            AppKeysRelationManager::class,
            AppUserMembershipsRelationManager::class,
            AppSettingsRelationManager::class,
            FeatureFlagsRelationManager::class,
            MediaCollectionsRelationManager::class,
            MediaItemsRelationManager::class,
            DeviceTypesRelationManager::class,
            DevicesRelationManager::class,
            DeviceCheckInsRelationManager::class,
            DynamicEntitiesRelationManager::class,
            DynamicRecordsRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListStudioApps::route('/'),
            'create' => CreateStudioApp::route('/create'),
            'view' => ViewStudioApp::route('/{record}'),
            'edit' => EditStudioApp::route('/{record}/edit'),
            'workspace' => AppWorkspace::route('/{record}/workspace'),
            'data-model-builder' => DataModelBuilder::route('/{record}/data-model-builder'),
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
