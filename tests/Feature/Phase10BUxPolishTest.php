<?php

use App\Filament\Resources\ApiRequestLogs\ApiRequestLogResource;
use App\Filament\Resources\AppKeys\AppKeyResource;
use App\Filament\Resources\AppModules\AppModuleResource;
use App\Filament\Resources\AppSettings\AppSettingResource;
use App\Filament\Resources\AppUserMemberships\AppUserMembershipResource;
use App\Filament\Resources\ClientAccounts\ClientAccountResource;
use App\Filament\Resources\ClientUserMemberships\ClientUserMembershipResource;
use App\Filament\Resources\DeviceCheckIns\DeviceCheckInResource;
use App\Filament\Resources\DynamicEntities\DynamicEntityResource;
use App\Filament\Resources\DynamicFields\DynamicFieldResource;
use App\Filament\Resources\DynamicRecords\DynamicRecordResource;
use App\Filament\Resources\FeatureFlags\FeatureFlagResource;
use App\Filament\Resources\MediaCollections\MediaCollectionResource;
use App\Filament\Resources\MediaItems\MediaItemResource;
use App\Filament\Resources\StudioApps\StudioAppResource;

describe('Phase 10B — Navigation Labels', function () {
    it('StudioAppResource uses API Apps label', function () {
        expect(StudioAppResource::getNavigationLabel())->toBe('API Apps');
    });

    it('StudioAppResource uses API Apps navigation group', function () {
        expect(StudioAppResource::getNavigationGroup())->toBe('API Apps');
    });

    it('AppModuleResource uses Features label', function () {
        expect(AppModuleResource::getNavigationLabel())->toBe('Features');
    });

    it('AppKeyResource uses API Keys label', function () {
        expect(AppKeyResource::getNavigationLabel())->toBe('API Keys');
    });

    it('AppUserMembershipResource uses App Access label', function () {
        expect(AppUserMembershipResource::getNavigationLabel())->toBe('App Access');
    });

    it('AppSettingResource uses Settings label', function () {
        expect(AppSettingResource::getNavigationLabel())->toBe('Settings');
    });

    it('ApiRequestLogResource uses API Logs label', function () {
        expect(ApiRequestLogResource::getNavigationLabel())->toBe('API Logs');
    });

    it('MediaCollectionResource uses Media Collections label', function () {
        expect(MediaCollectionResource::getNavigationLabel())->toBe('Media Collections');
    });

    it('MediaItemResource uses Uploaded Files label', function () {
        expect(MediaItemResource::getNavigationLabel())->toBe('Uploaded Files');
    });

    it('DynamicEntityResource uses Data Models label', function () {
        expect(DynamicEntityResource::getNavigationLabel())->toBe('Data Models');
    });

    it('DynamicFieldResource uses Fields label', function () {
        expect(DynamicFieldResource::getNavigationLabel())->toBe('Fields');
    });

    it('DynamicRecordResource uses Data Records label', function () {
        expect(DynamicRecordResource::getNavigationLabel())->toBe('Data Records');
    });

    it('ClientAccountResource uses Organizations label', function () {
        expect(ClientAccountResource::getNavigationLabel())->toBe('Organizations');
    });

    it('ClientUserMembershipResource uses Org Members label', function () {
        expect(ClientUserMembershipResource::getNavigationLabel())->toBe('Org Members');
    });

    it('FeatureFlagResource uses Feature Flags label', function () {
        expect(FeatureFlagResource::getNavigationLabel())->toBe('Feature Flags');
    });
});

describe('Phase 10B — Model Labels', function () {
    it('StudioApp has API App model label', function () {
        expect(StudioAppResource::getModelLabel())->toBe('API App');
    });

    it('AppModule has Feature model label', function () {
        expect(AppModuleResource::getModelLabel())->toBe('Feature');
    });

    it('AppKey has API Key model label', function () {
        expect(AppKeyResource::getModelLabel())->toBe('API Key');
    });

    it('DynamicEntity has Data Model model label', function () {
        expect(DynamicEntityResource::getModelLabel())->toBe('Data Model');
    });

    it('DynamicField has Field model label', function () {
        expect(DynamicFieldResource::getModelLabel())->toBe('Field');
    });

    it('DynamicRecord has Data Record model label', function () {
        expect(DynamicRecordResource::getModelLabel())->toBe('Data Record');
    });

    it('ClientAccount has Organization model label', function () {
        expect(ClientAccountResource::getModelLabel())->toBe('Organization');
    });
});

describe('Phase 10B — Read-only Resources Unchanged', function () {
    it('ApiRequestLogResource has no create page', function () {
        $pages = ApiRequestLogResource::getPages();
        expect($pages)->not->toHaveKey('create');
        expect($pages)->toHaveKey('index');
        expect($pages)->toHaveKey('view');
    });

    it('DeviceCheckInResource has no create page', function () {
        $pages = DeviceCheckInResource::getPages();
        expect($pages)->not->toHaveKey('create');
        expect($pages)->toHaveKey('index');
        expect($pages)->toHaveKey('view');
    });
});
