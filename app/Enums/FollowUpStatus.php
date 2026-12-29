<?php

namespace App\Enums;

enum FollowUpStatus: string
{
    case Pending = 'pending';
    case Booked = 'booked';
    case Completed = 'completed';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Pending',
            self::Booked => 'Booked',
            self::Completed => 'Completed',
            self::Cancelled => 'Cancelled',
        };
    }

    /** Badge colour token used by the x-badge component. */
    public function tone(): string
    {
        return match ($this) {
            self::Pending => 'amber',
            self::Booked => 'blue',
            self::Completed => 'green',
            self::Cancelled => 'gray',
        };
    }

    /** @return list<self> */
    public static function open(): array
    {
        return [self::Pending, self::Booked];
    }
}
