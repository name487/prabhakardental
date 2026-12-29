<?php

namespace App\Enums;

enum TreatmentStatus: string
{
    case Recommended = 'recommended';
    case Planned = 'planned';
    case InProgress = 'in_progress';
    case Completed = 'completed';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::Recommended => 'Recommended',
            self::Planned => 'Planned',
            self::InProgress => 'In Progress',
            self::Completed => 'Completed',
            self::Cancelled => 'Cancelled',
        };
    }

    /** Badge colour token used by the x-badge component. */
    public function tone(): string
    {
        return match ($this) {
            self::Recommended => 'violet',
            self::Planned => 'blue',
            self::InProgress => 'amber',
            self::Completed => 'green',
            self::Cancelled => 'gray',
        };
    }

    /** @return list<self> */
    public static function open(): array
    {
        return [self::Recommended, self::Planned, self::InProgress];
    }
}
