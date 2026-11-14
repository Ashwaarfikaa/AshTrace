<?php

namespace App\Enums;

enum ExceptionStatus: string
{
    case OPEN = 'OPEN';
    case INVESTIGATING = 'INVESTIGATING';
    case RESOLVED = 'RESOLVED';

    /**
     * Allowed workflow: OPEN -> INVESTIGATING -> RESOLVED (OPEN -> RESOLVED is allowed for quick fixes).
     * RESOLVED is terminal; a new exception must be opened if the problem reoccurs.
     *
     * @return array<string, array<self>>
     */
    public static function transitions(): array
    {
        return [
            self::OPEN->value => [self::INVESTIGATING, self::RESOLVED],
            self::INVESTIGATING->value => [self::RESOLVED],
            self::RESOLVED->value => [],
        ];
    }

    public function canTransitionTo(self $target): bool
    {
        return in_array($target, self::transitions()[$this->value], true);
    }

    public function isActive(): bool
    {
        return $this !== self::RESOLVED;
    }

    public function badgeClasses(): string
    {
        return match ($this) {
            self::OPEN => 'bg-rose-50 text-rose-700 border-rose-300',
            self::INVESTIGATING => 'bg-amber-50 text-amber-700 border-amber-300',
            self::RESOLVED => 'bg-emerald-50 text-emerald-700 border-emerald-300',
        };
    }
}
