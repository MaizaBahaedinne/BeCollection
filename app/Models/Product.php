<?php

namespace App\Models;

use App\Enums\CustomShape;
use App\Models\Concerns\HasTranslations;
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
        'custom_shape' => CustomShape::class,
    ];

    public function scopePublished(Builder $query): void
    {
        $query->where('is_published', true)->whereHas('category', fn (Builder $q) => $q->where('is_active', true));
    }

    /** Produits proposés dans « For You ». */
    public function scopeCustomizable(Builder $query): void
    {
        $query->published()->whereNotNull('custom_shape')->whereHas('variants', fn (Builder $q) => $q->where('is_active', true));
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
