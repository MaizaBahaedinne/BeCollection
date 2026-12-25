<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

enum Role: string implements HasLabel
{
    case Admin = 'admin';
    case Manager = 'manager';
    case Seller = 'seller';

    public function getLabel(): string
    {
        return match ($this) {
            self::Admin => 'Administrateur',
            self::Manager => 'Responsable de magasin',
            self::Seller => 'Vendeur',
        };
    }
}
