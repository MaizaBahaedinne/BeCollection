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

    /** Montant retiré. En arabe, le signe reste collé au nombre. */
    public static function minus(int $millimes): string
    {
        return app()->getLocale() === 'ar'
            ? "\u{2066}-".number_format($millimes / 1000, 3, ',', '.')."\u{2069} د.ت"
            : '-'.self::format($millimes);
    }
}
