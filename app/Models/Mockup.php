<?php

namespace App\Models;

use App\Enums\MockupShape;
use App\Models\Concerns\HasMockup;
use App\Models\Concerns\HasTranslations;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

class Mockup extends Model
{
    use HasMockup, HasTranslations;

    protected $guarded = [];

    protected $casts = ['name' => 'array', 'shape' => MockupShape::class, 'zone' => 'array', 'color_ids' => 'array', 'sizes' => 'array', 'is_active' => 'boolean'];

    protected static function booted(): void
    {
        static::creating(function (self $mockup) {
            $base = Str::slug($mockup->t('name', 'fr')) ?: 'maquette';
            $mockup->slug ??= static::where('slug', $base)->exists() ? $base.'-'.Str::lower(Str::random(5)) : $base;
        });
    }

    /**
     * Couleurs proposées. Une photo garde la sienne ; un dessin sans choix prend toutes les couleurs du site.
     *
     * @return Collection<int, Color>
     */
    public function palette(): Collection
    {
        if (! $this->shape) {
            return collect();
        }
        $colors = $this->color_ids ? Color::findMany($this->color_ids) : Color::orderBy('id')->get();

        return $colors->toBase();
    }
}
