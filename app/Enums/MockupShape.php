<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

/** Maquettes dessinées, fournies avec le site (voir components/site/mockups.blade.php). */
enum MockupShape: string implements HasLabel
{
    case Tee = 'tee';
    case LongSleeve = 'longsleeve';
    case Sweatshirt = 'sweatshirt';
    case Hoodie = 'hoodie';
    case Pull = 'pull';
    case Cap = 'cap';
    case Tote = 'tote';

    public function getLabel(): string
    {
        return match ($this) {
            self::Tee => 'T-shirt',
            self::LongSleeve => 'T-shirt à manches longues',
            self::Sweatshirt => 'Sweatshirt',
            self::Hoodie => 'Hoodie',
            self::Pull => 'Pull',
            self::Cap => 'Casquette',
            self::Tote => 'Tote bag',
        };
    }

    public function hasBack(): bool
    {
        return $this !== self::Cap;
    }

    /** @return array{0: int, 1: int, 2: int, 3: int} Gauche, haut, largeur, hauteur, en % de la maquette. */
    public function zone(string $side): array
    {
        return match (true) {
            $this === self::Cap => [36, 32, 28, 18],
            $this === self::Tote => [28, 45, 44, 44],
            $this === self::Hoodie && $side === 'front' => [30, 30, 40, 29],
            $side === 'back' => [30, 21, 40, 60],
            default => [30, 25, 40, 56],
        };
    }
}
