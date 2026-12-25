<?php

namespace App\Services;

use App\Models\ProductVariant;
use App\Models\Store;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

class Cart
{
    private const KEY = 'cart';

    /** @return array<int, int> */
    public function lines(): array
    {
        return session(self::KEY, []);
    }

    public function count(): int
    {
        return array_sum($this->lines());
    }

    public function set(int $variantId, int $quantity): void
    {
        $lines = $this->lines();
        if ($quantity > 0) {
            $lines[$variantId] = $quantity;
        } else {
            unset($lines[$variantId]);
        }
        session([self::KEY => $lines]);
    }

    public function clear(): void
    {
        session()->forget(self::KEY);
    }

    /** Articles encore en vente. Les autres sont retirés du panier. */
    public function items(): Collection
    {
        $lines = $this->lines();
        $variants = self::sellable()->with(['product.images', 'product.category', 'color'])->findMany(array_keys($lines))->keyBy('id');
        session([self::KEY => array_intersect_key($lines, $variants->all())]);

        return collect($this->lines())->map(fn (int $quantity, int $id) => (object) [
            'variant' => $variants[$id],
            'quantity' => $quantity,
            'total' => $variants[$id]->finalPrice() * $quantity,
        ]);
    }

    public static function sellable(): Builder
    {
        return ProductVariant::query()->where('is_active', true)->whereHas('product', fn (Builder $q) => $q->published());
    }

    /** Plus grande quantité que l'on peut commander, en livraison ou en retrait. */
    public static function available(ProductVariant $variant): int
    {
        return (int) $variant->stockLevels()
            ->whereHas('store', fn (Builder $q) => $q->where('is_active', true)->where(fn (Builder $s) => $s->where('ships_online', true)->orWhere('pickup_enabled', true)))
            ->max('quantity');
    }

    /** Magasins où toute la commande peut être retirée. */
    public function pickupStores(): Collection
    {
        $query = Store::where(['is_active' => true, 'pickup_enabled' => true])->orderBy('position')->orderBy('name');
        foreach ($this->lines() as $id => $quantity) {
            $query->whereHas('stockLevels', fn (Builder $q) => $q->where('product_variant_id', $id)->where('quantity', '>=', $quantity));
        }

        return $query->get();
    }
}
