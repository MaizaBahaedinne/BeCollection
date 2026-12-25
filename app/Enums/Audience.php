<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

enum Audience: string implements HasLabel
{
    case Women = 'femme';
    case Men = 'homme';
    case Kids = 'enfant';

    public function getLabel(): string
    {
        return __('site.audiences.'.$this->value);
    }
}
