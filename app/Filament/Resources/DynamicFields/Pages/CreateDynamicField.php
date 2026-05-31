<?php

namespace App\Filament\Resources\DynamicFields\Pages;

use App\Filament\Resources\DynamicFields\DynamicFieldResource;
use Filament\Resources\Pages\CreateRecord;

class CreateDynamicField extends CreateRecord
{
    protected static string $resource = DynamicFieldResource::class;
}
