<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

enum PromotionScope: string implements HasLabel
{
    case All = 'all';
    case Categories = 'categories';
    case Products = 'products';

    public function getLabel(): string
    {
        return match ($this) {
            self::All => 'Tous les produits',
            self::Categories => 'Des catégories',
            self::Products => 'Des produits choisis',
        };
    }
}
