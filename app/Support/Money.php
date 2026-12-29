<?php

namespace App\Support;

/**
 * Money is stored as decimal rupees and always added up as integer paise.
 */
final class Money
{
    public static function toPaise(string|int|float|null $rupees): int
    {
        return (int) round((float) $rupees * 100);
    }

    public static function fromPaise(int $paise): string
    {
        return number_format($paise / 100, 2, '.', '');
    }

    /** Formats with the Indian digit grouping, e.g. ₹1,25,000.00 */
    public static function format(string|int|float|null $rupees): string
    {
        $paise = self::toPaise($rupees);
        [$whole, $fraction] = explode('.', self::fromPaise(abs($paise)));
        if (strlen($whole) > 3) {
            $whole = preg_replace('/\B(?=(\d{2})+$)/', ',', substr($whole, 0, -3)).','.substr($whole, -3);
        }

        return ($paise < 0 ? '-' : '').'₹'.$whole.($fraction === '00' ? '' : '.'.$fraction);
    }
}
