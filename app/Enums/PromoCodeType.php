<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

enum PromoCodeType: string implements HasLabel
{
    case Percent = 'percent';
    case Amount = 'amount';
    case Shipping = 'shipping';

    public function getLabel(): string
    {
        return match ($this) {
            self::Percent => 'Pourcentage',
            self::Amount => 'Montant en dinars',
            self::Shipping => 'Livraison gratuite',
        };
    }
}
