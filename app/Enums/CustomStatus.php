<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

enum CustomStatus: string implements HasColor, HasLabel
{
    case New = 'new';
    case Quoted = 'quoted';
    case Accepted = 'accepted';
    case Making = 'making';
    case Ready = 'ready';
    case Completed = 'completed';
    case Refused = 'refused';
    case Cancelled = 'cancelled';

    public function getLabel(): string
    {
        return match ($this) {
            self::New => 'Nouvelle demande',
            self::Quoted => 'Attend la réponse du client',
            self::Accepted => 'Devis accepté',
            self::Making => 'En fabrication',
            self::Ready => 'Prête',
            self::Completed => 'Remise et payée',
            self::Refused => 'Devis refusé',
            self::Cancelled => 'Annulée',
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::New, self::Accepted => 'warning',
            self::Quoted, self::Making, self::Ready => 'info',
            self::Completed => 'success',
            self::Refused, self::Cancelled => 'danger',
        };
    }

    public function actionLabel(): string
    {
        return match ($this) {
            self::Making => 'Lancer la fabrication',
            self::Ready => 'Marquer prête',
            self::Completed => 'Marquer remise et payée',
            self::Cancelled => 'Annuler la demande',
            default => $this->getLabel(),
        };
    }

    /**
     * Étapes que l'équipe peut choisir. Accepter ou refuser revient au client.
     *
     * @return array<self>
     */
    public function next(): array
    {
        return match ($this) {
            self::New, self::Quoted => [self::Cancelled],
            self::Accepted => [self::Making, self::Cancelled],
            self::Making => [self::Ready, self::Cancelled],
            self::Ready => [self::Completed, self::Cancelled],
            default => [],
        };
    }
}
