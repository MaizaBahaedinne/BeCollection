<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

enum OrderStatus: string implements HasColor, HasLabel
{
    case New = 'new';
    case Confirmed = 'confirmed';
    case Ready = 'ready';
    case Shipped = 'shipped';
    case Completed = 'completed';
    case Cancelled = 'cancelled';
    case Returned = 'returned';

    public function getLabel(): string
    {
        return match ($this) {
            self::New => 'Nouvelle',
            self::Confirmed => 'Confirmée',
            self::Ready => 'Prête',
            self::Shipped => 'Expédiée',
            self::Completed => 'Remise et payée',
            self::Cancelled => 'Annulée',
            self::Returned => 'Retournée',
        };
    }

    public function actionLabel(): string
    {
        return match ($this) {
            self::New => 'Rouvrir',
            self::Confirmed => 'Confirmer',
            self::Ready => 'Marquer prête',
            self::Shipped => 'Marquer expédiée',
            self::Completed => 'Marquer remise et payée',
            self::Cancelled => 'Annuler la commande',
            self::Returned => 'Marquer retournée',
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::New => 'warning',
            self::Confirmed, self::Ready, self::Shipped => 'info',
            self::Completed => 'success',
            self::Cancelled, self::Returned => 'danger',
        };
    }

    /** Les pièces reviennent en stock. */
    public function restocks(): bool
    {
        return in_array($this, [self::Cancelled, self::Returned], true);
    }

    /** @return array<self> */
    public function next(Fulfilment $fulfilment): array
    {
        return match ($this) {
            self::New => [self::Confirmed, self::Cancelled],
            self::Confirmed => [self::Ready, self::Cancelled],
            self::Ready => [$fulfilment === Fulfilment::Delivery ? self::Shipped : self::Completed, self::Cancelled],
            self::Shipped => [self::Completed, self::Returned],
            default => [],
        };
    }
}
