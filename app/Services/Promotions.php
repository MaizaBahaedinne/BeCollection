<?php

namespace App\Services;

use App\Enums\PromotionScope;
use App\Models\Product;
use App\Models\Promotion;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/** Promotions en cours. Lues une seule fois par page. */
class Promotions
{
    private ?Collection $all = null;

    /** @return Collection<int, Promotion> */
    public function running(): Collection
    {
        $this->all ??= Promotion::with(['categories:id', 'products:id'])->where('is_active', true)->where('ends_at', '>', now())->get();

        return $this->all->filter->isRunning();
    }

    public function flush(): void
    {
        $this->all = null;
    }

    /** La plus forte s'applique seule : deux promotions ne s'ajoutent pas. */
    public function for(Product $product): ?Promotion
    {
        return $this->running()->filter->covers($product)->sortByDesc('percent')->first();
    }

    /** Arrondi aux 100 millimes inférieurs : le total se paie en espèces. */
    public static function reduce(int $price, int $percent): int
    {
        $reduced = intdiv($price * (100 - $percent), 100);

        return $reduced >= 100 ? intdiv($reduced, 100) * 100 : $reduced;
    }

    /** @param Builder<Product> $query */
    public function limit(Builder $query): Builder
    {
        $running = $this->running();
        if ($running->contains('scope', PromotionScope::All)) {
            return $query;
        }
        $ids = fn (PromotionScope $scope, string $relation) => $running->where('scope', $scope)->flatMap(fn (Promotion $p) => $p->{$relation}->pluck('id'))->unique()->all();

        return $query->where(fn (Builder $q) => $q
            ->whereIn('category_id', $ids(PromotionScope::Categories, 'categories'))
            ->orWhereIn('products.id', $ids(PromotionScope::Products, 'products')));
    }

    /** Y a-t-il quelque chose à montrer dans la rubrique Promotions ? */
    public function any(): bool
    {
        return $this->running()->isNotEmpty() && $this->limit(Product::published())->exists();
    }
}
