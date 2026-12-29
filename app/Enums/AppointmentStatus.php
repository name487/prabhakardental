<?php

namespace App\Enums;

enum AppointmentStatus: string
{
    case Booked = 'booked';
    case CheckedIn = 'checked_in';
    case Completed = 'completed';
    case Cancelled = 'cancelled';
    case NoShow = 'no_show';

    public function label(): string
    {
        return match ($this) {
            self::Booked => 'Booked',
            self::CheckedIn => 'Checked in',
            self::Completed => 'Completed',
            self::Cancelled => 'Cancelled',
            self::NoShow => 'No show',
        };
    }

    /** Badge colour token used by the x-badge component. */
    public function tone(): string
    {
        return match ($this) {
            self::Booked => 'blue',
            self::CheckedIn => 'amber',
            self::Completed => 'green',
            self::Cancelled => 'gray',
            self::NoShow => 'red',
        };
    }
}
