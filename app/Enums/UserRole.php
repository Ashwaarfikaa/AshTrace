<?php

namespace App\Enums;

enum UserRole: string
{
    case ADMIN = 'ADMIN';
    case OPERATOR = 'OPERATOR';
    case CUSTOMER = 'CUSTOMER';

    /**
     * Get human-friendly label for display.
     */
    public function label(): string
    {
        return match ($this) {
            self::ADMIN => __('System Administrator'),
            self::OPERATOR => __('Logistics Operator'),
            self::CUSTOMER => __('Cargo Customer'),
        };
    }
}

