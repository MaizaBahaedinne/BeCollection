<?php

namespace App\Models\Concerns;

/** Maquette dessinée ou photo : colonnes shape, front_path, back_path et zone. */
trait HasMockup
{
    /** @return array<string> */
    public function sides(): array
    {
        return ($this->shape ? $this->shape->hasBack() : $this->back_path !== null) ? ['front', 'back'] : ['front'];
    }

    /** @return array<int> Gauche, haut, largeur, hauteur, en %. */
    public function zoneFor(string $side): array
    {
        if ($this->shape) {
            return $this->shape->zone($side);
        }
        // Par nom : la base peut changer l'ordre des clés.
        $zone = [...['left' => 30, 'top' => 25, 'width' => 40, 'height' => 45], ...($this->zone ?? [])];

        return [(int) $zone['left'], (int) $zone['top'], (int) $zone['width'], (int) $zone['height']];
    }
}
