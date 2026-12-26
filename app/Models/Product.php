<?php

namespace App\Models;

use App\Models\Concerns\HasTranslations;
use App\Services\Promotions;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Product extends Model
{
    use HasTranslations;

    protected $guarded = [];

    protected $casts = [
        'name' => 'array',
        'description' => 'array',
        'audiences' => 'array',
        'seo_title' => 'array',
        'seo_description' => 'array',
        'is_published' => 'boolean',
    ];

    public function scopePublished(Builder $query): void
    {
        $query->where('is_published', true)->whereHas('category', fn (Builder $q) => $q->where('is_active', true));
    }

    /** Prix après la promotion en cours, s'il y en a une. */
    public function reduced(?int $price = null): int
    {
        $price ??= $this->price;
        $promotion = $this->promotion();

        return $promotion ? Promotions::reduce($price, $promotion->percent) : $price;
    }

    public function promotion(): ?Promotion
    {
        return app(Promotions::class)->for($this);
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function variants(): HasMany
    {
        return $this->hasMany(ProductVariant::class);
    }

    public function images(): HasMany
    {
        return $this->hasMany(ProductImage::class)->orderBy('position');
    }
}
