<?php

namespace App\Filament\Support;

use Filament\Forms\Components\TextInput;

/** Saisie en dinars, enregistrement en millimes. */
class PriceInput
{
    public static function make(string $name): TextInput
    {
        return TextInput::make($name)
            ->suffix('DT')
            ->numeric()
            ->minValue(0)
            ->maxValue(100000)
            ->step(0.001)
            ->rule('decimal:0,3')
            ->formatStateUsing(fn ($state) => $state === null ? null : $state / 1000)
            ->dehydrateStateUsing(fn ($state) => blank($state) ? null : (int) round($state * 1000));
    }
}
