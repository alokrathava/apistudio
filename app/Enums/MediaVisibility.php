<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

enum MediaVisibility: string implements HasColor, HasLabel
{
    case Public = 'public';
    case Private = 'private';
    case Internal = 'internal';

    public function getLabel(): string
    {
        return match ($this) {
            self::Public => 'Public',
            self::Private => 'Private',
            self::Internal => 'Internal',
        };
    }

    public function getColor(): string|array|null
    {
        return match ($this) {
            self::Public => 'success',
            self::Private => 'gray',
            self::Internal => 'warning',
        };
    }
}
