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
            self::PORT => __('Seaport Terminal'),
            self::AIRPORT => __('International Airport'),
            self::WAREHOUSE => __('Bonded Logistics Warehouse'),
            self::CITY => __('Metropolitan Distribution Hub'),
        };
    }
}

