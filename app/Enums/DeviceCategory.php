<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

enum DeviceCategory: string implements HasLabel
{
    case Mobile = 'mobile';
    case Tablet = 'tablet';
    case Robot = 'robot';
    case Kiosk = 'kiosk';
    case Sensor = 'sensor';
    case Gateway = 'gateway';
    case Wearable = 'wearable';
    case Unknown = 'unknown';

    public function getLabel(): string
    {
        return match ($this) {
            self::Mobile => 'Mobile',
            self::Tablet => 'Tablet',
            self::Robot => 'Robot',
            self::Kiosk => 'Kiosk',
            self::Sensor => 'Sensor',
            self::Gateway => 'Gateway',
            self::Wearable => 'Wearable',
            self::Unknown => 'Unknown',
        };
    }
}
