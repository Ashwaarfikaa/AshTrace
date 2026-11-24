<?php

namespace App\Enums;

enum ShipmentStatus: string
{
    case CREATED = 'CREATED';
    case BOOKED = 'BOOKED';
    case PICKED_UP = 'PICKED_UP';
    case IN_TRANSIT = 'IN_TRANSIT';
    case DELIVERED = 'DELIVERED';
    case CANCELLED = 'CANCELLED';

    /**
     * Map of explicitly allowed status transitions.
     * Business Rule:
     * - CREATED -> BOOKED, CANCELLED
     * - BOOKED -> PICKED_UP, CANCELLED
     * - PICKED_UP -> IN_TRANSIT
     * - IN_TRANSIT -> DELIVERED
     * - DELIVERED -> Terminal (no transitions)
     * - CANCELLED -> Terminal (no transitions)
     *
     * @return array<string, array<self>>
     */
    public static function transitions(): array
    {
        return [
            self::CREATED->value => [self::BOOKED, self::CANCELLED],
            self::BOOKED->value => [self::PICKED_UP, self::CANCELLED],
            self::PICKED_UP->value => [self::IN_TRANSIT],
            self::IN_TRANSIT->value => [self::DELIVERED],
            self::DELIVERED->value => [],
            self::CANCELLED->value => [],
        ];
    }

    /**
     * Check if the current status can transition to a target status.
     */
    public function canTransitionTo(self $target): bool
    {
        $allowed = self::transitions()[$this->value] ?? [];

        return in_array($target, $allowed, true);
    }

    /**
     * Determine if this status is terminal (cannot transition further).
     */
    public function isTerminal(): bool
    {
        return empty(self::transitions()[$this->value] ?? []);
    }

    /**
     * Get a human-readable display label.
     */
    public function label(): string
    {
        return match ($this) {
            self::CREATED => __('Created (Draft)'),
            self::BOOKED => __('Booked & Scheduled'),
            self::PICKED_UP => __('Picked Up / Loaded'),
            self::IN_TRANSIT => __('In Transit'),
            self::DELIVERED => __('Delivered & Released'),
            self::CANCELLED => __('Cancelled'),
        };
    }

    /**
     * Tailwind CSS badge styling classes for Blade UI.
     */
    public function badgeClasses(): string
    {
        return match ($this) {
            self::CREATED => 'bg-slate-100 text-slate-700 border-slate-300',
            self::BOOKED => 'bg-blue-50 text-blue-700 border-blue-300',
            self::PICKED_UP => 'bg-amber-50 text-amber-700 border-amber-300',
            self::IN_TRANSIT => 'bg-sky-50 text-sky-700 border-sky-300 animate-pulse',
            self::DELIVERED => 'bg-emerald-50 text-emerald-700 border-emerald-300',
            self::CANCELLED => 'bg-rose-50 text-rose-700 border-rose-300',
        };
    }
}

