<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

/** Dessin utilisé pour l'aperçu d'un article personnalisé. */
enum CustomShape: string implements HasLabel
{
    case Tee = 'tee';
    case Hoodie = 'hoodie';
    case Cap = 'cap';

    public function getLabel(): string
    {
        return match ($this) {
            self::Tee => 'T-shirt',
            self::Hoodie => 'Sweat à capuche',
            self::Cap => 'Casquette',
        };
    }

    public function hasBack(): bool
    {
        return $this !== self::Cap;
    }
}
