<?php

namespace App\Enums;

enum ConsultationStatus: string
{
    case Draft = 'draft';
    case Completed = 'completed';

    public function label(): string
    {
        return match ($this) {
            self::Draft => 'In progress',
            self::Completed => 'Completed',
        };
    }

    /** Badge colour token used by the x-badge component. */
    public function tone(): string
    {
        return match ($this) {
            self::Draft => 'amber',
            self::Completed => 'green',
        };
    }
}
