<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

enum AppUserRole: string implements HasLabel
{
    case Owner = 'owner';
    case Admin = 'admin';
    case Developer = 'developer';
    case Viewer = 'viewer';

    public function getLabel(): string
    {
        return match ($this) {
            self::Owner => 'Owner',
            self::Admin => 'Admin',
            self::Developer => 'Developer',
            self::Viewer => 'Viewer',
        };
    }
}
