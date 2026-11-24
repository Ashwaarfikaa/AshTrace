<?php

namespace App\Enums;

enum ExceptionType: string
{
    case CUSTOMS_HOLD = 'CUSTOMS_HOLD';
    case WEATHER_DELAY = 'WEATHER_DELAY';
    case PORT_CONGESTION = 'PORT_CONGESTION';
    case DAMAGED = 'DAMAGED';
    case MISROUTED = 'MISROUTED';
    case DOCUMENTATION_ISSUE = 'DOCUMENTATION_ISSUE';

    public function label(): string
    {
        return match ($this) {
            self::CUSTOMS_HOLD => __('Customs Hold'),
            self::WEATHER_DELAY => __('Weather Delay'),
            self::PORT_CONGESTION => __('Port Congestion'),
            self::DAMAGED => __('Cargo Damaged'),
            self::MISROUTED => __('Misrouted'),
            self::DOCUMENTATION_ISSUE => __('Documentation Issue'),
        };
    }
}
