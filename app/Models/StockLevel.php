<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Quantité actuelle. À modifier uniquement via StockService, qui garde l historique. */
class StockLevel extends Model
{
    protected $guarded = [];

    /** Crée les lignes à zéro d'un nouveau magasin ou d'une nouvelle déclinaison. */
    public static function fillMissing(?int $storeId = null, ?int $variantId = null): void
    {
        $stores = $storeId ? [$storeId] : Store::pluck('id')->all();
        $variants = $variantId ? [$variantId] : ProductVariant::pluck('id')->all();
        $rows = [];
        foreach ($stores as $store) {
            foreach ($variants as $variant) {
                $rows[] = ['store_id' => $store, 'product_variant_id' => $variant, 'quantity' => 0, 'created_at' => now(), 'updated_at' => now()];
            }
        }
        foreach (array_chunk($rows, 500) as $chunk) {
            static::query()->insertOrIgnore($chunk);
        }
    }

    public function store(): BelongsTo
    {
        return $this->belongsTo(Store::class);
    }

    public function variant(): BelongsTo
    {
        return $this->belongsTo(ProductVariant::class, 'product_variant_id');
    }
}
