<?php

namespace App\Models;

use App\Enums\PromotionScope;
use App\Models\Concerns\HasPeriod;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Promotion extends Model
{
    use HasPeriod;

    protected $guarded = [];

    protected $casts = ['scope' => PromotionScope::class, 'percent' => 'integer', 'starts_at' => 'datetime', 'ends_at' => 'datetime', 'is_active' => 'boolean'];

    public function categories(): BelongsToMany
    {
        return $this->belongsToMany(Category::class);
    }

    public function products(): BelongsToMany
    {
        return $this->belongsToMany(Product::class);
    }

    public function covers(Product $product): bool
    {
        return match ($this->scope) {
            PromotionScope::All => true,
            PromotionScope::Categories => $this->categories->contains('id', $product->category_id),
            PromotionScope::Products => $this->products->contains('id', $product->id),
        };
    }
}
