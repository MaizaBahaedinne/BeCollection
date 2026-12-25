<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

enum Fulfilment: string implements HasLabel
{
    case Delivery = 'delivery';
    case Pickup = 'pickup';

    public function getLabel(): string
    {
        return $this === self::Delivery ? 'Livraison' : 'Retrait en magasin';
    }
}
