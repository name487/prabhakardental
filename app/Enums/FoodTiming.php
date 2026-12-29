<?php

namespace App\Enums;

enum FoodTiming: string
{
    case Before = 'before';
    case After = 'after';
    case With = 'with';
    case Any = 'any';

    public function label(): string
    {
        return match ($this) {
            self::Before => 'Before food',
            self::After => 'After food',
            self::With => 'With food',
            self::Any => 'Any time',
        };
    }
}
