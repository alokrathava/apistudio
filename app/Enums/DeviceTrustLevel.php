<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

enum DeviceTrustLevel: string implements HasColor, HasLabel
{
    case Unknown = 'unknown';
    case Trusted = 'trusted';
    case Limited = 'limited';
    case Blocked = 'blocked';

    public function getLabel(): string
    {
        return match ($this) {
            self::Unknown => 'Unknown',
            self::Trusted => 'Trusted',
            self::Limited => 'Limited',
            self::Blocked => 'Blocked',
        };
    }

    public function getColor(): string|array|null
    {
        return match ($this) {
            self::Unknown => 'gray',
            self::Trusted => 'success',
            self::Limited => 'warning',
            self::Blocked => 'danger',
        };
    }
}
