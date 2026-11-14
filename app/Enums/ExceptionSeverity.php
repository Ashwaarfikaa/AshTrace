<?php

namespace App\Enums;

enum ExceptionSeverity: string
{
    case LOW = 'LOW';
    case MEDIUM = 'MEDIUM';
    case HIGH = 'HIGH';

    public function badgeClasses(): string
    {
        return match ($this) {
            self::LOW => 'bg-slate-100 text-slate-700 border-slate-300',
            self::MEDIUM => 'bg-amber-50 text-amber-700 border-amber-300',
            self::HIGH => 'bg-rose-50 text-rose-700 border-rose-300',
        };
    }
}
