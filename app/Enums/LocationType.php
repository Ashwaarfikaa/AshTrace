<?php

namespace App\Enums;

enum LocationType: string
{
    case PORT = 'PORT';
    case AIRPORT = 'AIRPORT';
    case WAREHOUSE = 'WAREHOUSE';
    case CITY = 'CITY';

    public function label(): string
    {
        return match ($this) {
            self::PORT => 'Seaport Terminal',
            self::AIRPORT => 'International Airport',
            self::WAREHOUSE => 'Bonded Logistics Warehouse',
            self::CITY => 'Metropolitan Distribution Hub',
        };
    }
}

