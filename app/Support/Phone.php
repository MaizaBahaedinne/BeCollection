<?php

namespace App\Support;

class Phone
{
    public const RULE = 'regex:/^[2-9]\d{7}$/';

    /** Accepte 20 123 456, +216 20123456 ou 0021620123456, rend 8 chiffres. */
    public static function normalize(?string $phone): string
    {
        return preg_replace('/^(00216|216)(?=\d{8}$)/', '', preg_replace('/\D/', '', (string) $phone));
    }
}
