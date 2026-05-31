<?php

namespace App\Filament\Resources\DynamicEntities\Pages;

use App\Filament\Resources\DynamicEntities\DynamicEntityResource;
use Filament\Resources\Pages\CreateRecord;

class CreateDynamicEntity extends CreateRecord
{
    protected static string $resource = DynamicEntityResource::class;
}
