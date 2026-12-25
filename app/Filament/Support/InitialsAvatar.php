<?php

namespace App\Filament\Support;

use Filament\AvatarProviders\Contracts\AvatarProvider;
use Illuminate\Database\Eloquent\Model;

/** Initiales dessinées sur place : aucun nom n'est envoyé à un service extérieur. */
class InitialsAvatar implements AvatarProvider
{
    public function get(Model $record): string
    {
        $initials = collect(preg_split('/\s+/u', trim((string) $record->getAttribute('name'))))->filter()->take(2)
            ->map(fn (string $word) => mb_strtoupper(mb_substr($word, 0, 1)))->join('');
        $svg = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 80 80"><rect width="80" height="80" fill="#000"/><text x="40" y="42" fill="#fff" font-family="sans-serif" font-size="32" font-weight="700" text-anchor="middle" dominant-baseline="central">'.e($initials).'</text></svg>';

        return 'data:image/svg+xml;base64,'.base64_encode($svg);
    }
}
