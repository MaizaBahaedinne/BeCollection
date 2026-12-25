<?php

namespace App\Support;

class Money
{
    public static function format(int $millimes): string
    {
        return match (app()->getLocale()) {
            'ar' => number_format($millimes / 1000, 3, ',', '.').' د.ت',
            'en' => 'TND '.number_format($millimes / 1000, 3),
            default => number_format($millimes / 1000, 3, ',', "\u{202F}").' DT',
        };
    }
}
