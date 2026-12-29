<?php

namespace App\Enums;

enum VisitStatus: string
{
    case Waiting = 'waiting';
    case InConsultation = 'in_consultation';
    case Completed = 'completed';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::Waiting => 'Waiting',
            self::InConsultation => 'In consultation',
            self::Completed => 'Completed',
            self::Cancelled => 'Left / cancelled',
        };
    }

    /** Badge colour token used by the x-badge component. */
    public function tone(): string
    {
        return match ($this) {
            self::Waiting => 'amber',
            self::InConsultation => 'blue',
            self::Completed => 'green',
            self::Cancelled => 'gray',
        };
    }
}
