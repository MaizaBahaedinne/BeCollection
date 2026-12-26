<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Validation\ValidationException;

class ProductVariant extends Model
{
    protected $guarded = [];

    protected $casts = ['is_active' => 'boolean'];

    protected static function booted(): void
    {
        static::saving(function (self $variant) {
            $exists = static::query()
                ->where('product_id', $variant->product_id)
                ->where('color_id', $variant->color_id)
                ->where('size', $variant->size)
                ->when($variant->exists, fn ($q) => $q->whereKeyNot($variant->getKey()))
                ->exists();

            if ($exists) {
                throw ValidationException::withMessages(['size' => 'Cette taille existe déjà dans cette couleur.']);
            }
        });
    }

    protected static function boot(): void
    {
        parent::boot();
        static::created(fn (self $variant) => StockLevel::fillMissing(variantId: $variant->id));
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function color(): BelongsTo
    {
        return $this->belongsTo(Color::class);
    }

    public function stockLevels(): HasMany
    {
        return $this->hasMany(StockLevel::class);
    }

    public function movements(): HasMany
    {
        return $this->hasMany(StockMovement::class);
    }

    public function listPrice(): int
    {
        return $this->price ?? $this->product->price;
    }

    /** Ce que le client paie, promotion comprise. */
    public function finalPrice(): int
    {
        return $this->product->reduced($this->listPrice());
    }
}
