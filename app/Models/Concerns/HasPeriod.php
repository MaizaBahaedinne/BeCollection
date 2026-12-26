<?php

namespace App\Models\Concerns;

/** Période de validité et état affiché dans l'admin. */
trait HasPeriod
{
    public function isRunning(): bool
    {
        return $this->is_active && ! $this->starts_at?->isFuture() && ! $this->ends_at?->isPast();
    }

    public function state(): string
    {
        return match (true) {
            ! $this->is_active => 'Arrêté',
            (bool) $this->ends_at?->isPast() => 'Terminé',
            (bool) $this->starts_at?->isFuture() => 'Prévu',
            default => 'En cours',
        };
    }
}
