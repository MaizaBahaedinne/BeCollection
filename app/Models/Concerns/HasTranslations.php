<?php

namespace App\Models\Concerns;

trait HasTranslations
{
    /** Texte dans la langue demandée, sinon en français. */
    public function t(string $field, ?string $locale = null): string
    {
        $values = $this->{$field} ?? [];

        return ($values[$locale ?? app()->getLocale()] ?? null) ?: ($values['fr'] ?? '');
    }
}
