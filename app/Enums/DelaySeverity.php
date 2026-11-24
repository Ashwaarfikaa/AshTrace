<?php

namespace App\Enums;

enum DelaySeverity: string
{
    case NONE = 'NONE';
    case LOW = 'LOW';
    case MEDIUM = 'MEDIUM';
    case HIGH = 'HIGH';

    /** Numeric rank used to detect that a delay got worse. */
    public function rank(): int
    {
        return match ($this) {
            self::NONE => 0,
            self::LOW => 1,
            self::MEDIUM => 2,
            self::HIGH => 3,
        };
    }

    public function label(): string
    {
        return match ($this) {
            self::NONE => __('On Time'),
            self::LOW => __('Low Delay (≤6h)'),
            self::MEDIUM => __('Medium Delay (≤24h)'),
            self::HIGH => __('High Delay (>24h)'),
        };
    }

    public function badgeClasses(): string
    {
        return match ($this) {
            self::NONE => 'bg-emerald-50 text-emerald-700 border-emerald-300',
            self::LOW => 'bg-yellow-50 text-yellow-700 border-yellow-300',
            self::MEDIUM => 'bg-orange-50 text-orange-700 border-orange-300',
            self::HIGH => 'bg-rose-50 text-rose-700 border-rose-300',
        };
    }
}
