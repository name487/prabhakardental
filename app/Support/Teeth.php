<?php

namespace App\Support;

/**
 * FDI (ISO 3950) two-digit tooth numbering.
 */
final class Teeth
{
    /** @return array{upper: list<int>, lower: list<int>} Viewed from the front: patient's right is on the left. */
    public static function permanent(): array
    {
        return [
            'upper' => [...range(18, 11), ...range(21, 28)],
            'lower' => [...range(48, 41), ...range(31, 38)],
        ];
    }

    /** @return array{upper: list<int>, lower: list<int>} */
    public static function primary(): array
    {
        return [
            'upper' => [...range(55, 51), ...range(61, 65)],
            'lower' => [...range(85, 81), ...range(71, 75)],
        ];
    }

    /** @return list<int> */
    public static function all(): array
    {
        return array_merge(...array_values(self::permanent()), ...array_values(self::primary()));
    }
}
