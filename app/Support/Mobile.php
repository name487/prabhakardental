<?php

namespace App\Support;

final class Mobile
{
    /** Ten digits for Indian mobiles, or + and digits for other countries. */
    public const RULE = 'regex:/^([6-9]\d{9}|\+(?!91)\d{8,15})$/';

    public static function normalise(?string $input): string
    {
        $trimmed = trim((string) $input);
        $digits = preg_replace('/\D/', '', $trimmed);

        if (strlen($digits) === 12 && str_starts_with($digits, '91')) {
            return substr($digits, 2);
        }
        if (strlen($digits) === 11 && str_starts_with($digits, '0')) {
            return substr($digits, 1);
        }

        return str_starts_with($trimmed, '+') && $digits !== '' ? '+'.$digits : $digits;
    }

    /** International digits without the plus sign, as WhatsApp expects. */
    public static function international(string $mobile): string
    {
        return str_starts_with($mobile, '+') ? substr($mobile, 1) : '91'.$mobile;
    }
}
