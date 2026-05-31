<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

enum ClientUserRole: string implements HasColor, HasLabel
{
    case Owner = 'owner';
    case Admin = 'admin';
    case Developer = 'developer';
    case Billing = 'billing';
    case Viewer = 'viewer';

    public function getLabel(): string
    {
        return match ($this) {
            self::Owner => 'Owner',
            self::Admin => 'Admin',
            self::Developer => 'Developer',
            self::Billing => 'Billing',
            self::Viewer => 'Viewer',
        };
    }

    public function getColor(): string|array|null
    {
        return match ($this) {
            self::Owner => 'danger',
            self::Admin => 'warning',
            self::Developer => 'info',
            self::Billing => 'primary',
            self::Viewer => 'gray',
        };
    }
}
