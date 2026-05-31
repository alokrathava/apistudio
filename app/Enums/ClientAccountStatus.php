<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

enum ClientAccountStatus: string implements HasColor, HasLabel
{
    case Active = 'active';
    case Trial = 'trial';
    case Suspended = 'suspended';
    case Archived = 'archived';

    public function getLabel(): string
    {
        return match ($this) {
            self::Active => 'Active',
            self::Trial => 'Trial',
            self::Suspended => 'Suspended',
            self::Archived => 'Archived',
        };
    }

    public function getColor(): string|array|null
    {
        return match ($this) {
            self::Active => 'success',
            self::Trial => 'info',
            self::Suspended => 'warning',
            self::Archived => 'gray',
        };
    }
}
