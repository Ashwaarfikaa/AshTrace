<?php

namespace App\Enums;

enum TransportMode: string
{
    case SEA = 'SEA';
    case AIR = 'AIR';
    case ROAD = 'ROAD';

    public function label(): string
    {
        return match ($this) {
            self::SEA => __('Ocean / Maritime'),
            self::AIR => __('Air Freight'),
            self::ROAD => __('Intermodal Trucking'),
        };
    }

    public function icon(): string
    {
        return match ($this) {
            self::SEA => 'Ship',
            self::AIR => 'Plane',
            self::ROAD => 'Truck',
        };
    }
}

