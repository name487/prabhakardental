<?php

namespace App\Enums;

enum VisitType: string
{
    case New = 'new';
    case FollowUp = 'follow_up';

    public function label(): string
    {
        return match ($this) {
            self::New => 'New',
            self::FollowUp => 'Follow-up',
        };
    }

    /** Badge colour token used by the x-badge component. */
    public function tone(): string
    {
        return match ($this) {
            self::New => 'blue',
            self::FollowUp => 'violet',
        };
    }
}
