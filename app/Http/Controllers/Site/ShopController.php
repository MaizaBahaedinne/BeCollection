<?php

namespace App\Http\Controllers\Site;

use App\Enums\Audience;
use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Product;
use App\Models\Store;
use App\Services\Promotions;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class ShopController extends Controller
{
    public function home(): View
    {
        return view('site.home', ['products' => $this->products()->take(8)->get()]);
    }

    public function catalog(): View
    {
        return $this->listing($this->products(), __('site.all_items'));
    }

    public function department(string $department): View
    {
        $products = $department === 'accessoires'
            ? $this->products()->whereHas('category', fn (Builder $q) => $q->where('is_accessory', true))
            : $this->products()->whereJsonContains('audiences', Audience::from($department)->value);

        return $this->listing($products, __("site.audiences.$department"));
    }

    public function promotions(Promotions $promotions): View|RedirectResponse
    {
        if (! $promotions->any()) {
            return redirect()->route('catalog');
        }

        return $this->listing($promotions->limit($this->products()), __('promo.title'));
    }

    public function category(string $slug): View
    {
        $category = Category::where(['slug' => $slug, 'is_active' => true])->firstOrFail();

        return $this->listing($this->products()->whereBelongsTo($category), $category->t('name'), $category);
    }

    public function product(string $slug): View
    {
        $product = Product::published()->with(['images', 'category', 'variants' => fn ($q) => $q->where('is_active', true)->orderBy('id'), 'variants.color', 'variants.stockLevels.store'])
            ->where('slug', $slug)->firstOrFail();

        $stores = $product->variants->mapWithKeys(fn ($variant) => [$variant->id => $variant->stockLevels
            ->filter(fn ($level) => $level->quantity > 0 && $level->store->is_active)->map(fn ($level) => $level->store)->values()]);
        // Une taille est en vente si un magasin peut l'expédier ou la remettre.
        $available = $stores->map(fn ($list) => $list->contains(fn (Store $store) => $store->ships_online || $store->pickup_enabled));

        return view('site.product', compact('product', 'stores', 'available'));
    }

    public function stores(): View
    {
        return view('site.stores', ['stores' => Store::where('is_active', true)->orderBy('position')->orderBy('name')->get()]);
    }

    private function products(): Builder
    {
        return Product::published()->with(['images', 'category'])->latest('id');
    }

    private function listing(Builder $products, string $title, ?Category $current = null): View
    {
        return view('site.catalog', [
            'title' => $title,
            'current' => $current,
            'products' => $products->paginate(24),
            'categories' => Category::where('is_active', true)->whereHas('products', fn (Builder $q) => $q->published())->orderBy('position')->get(),
        ]);
    }
}
