<?php

namespace App\Support;

use App\Models\Product;
use App\Models\Store;
use App\Services\Site;
use Illuminate\Support\Collection;

/** Données structurées schema.org. Uniquement ce qui est visible sur la page. */
class Schema
{
    public static function organization(Site $site): array
    {
        return array_filter([
            '@type' => 'Organization',
            '@id' => url('/').'#marque',
            'name' => 'Be Collection',
            'url' => route('home'),
            'logo' => asset('img/icone.png'),
            'description' => __('site.meta'),
            'areaServed' => 'TN',
            'legalName' => $site->get('company_name'),
            'telephone' => $site->get('contact_phone'),
            'email' => $site->get('contact_email'),
            'sameAs' => array_values(array_filter([$site->get('instagram'), $site->get('facebook'), $site->get('tiktok')])),
        ]);
    }

    public static function website(): array
    {
        return ['@type' => 'WebSite', '@id' => url('/').'#site', 'name' => 'Be Collection', 'url' => route('home'), 'inLanguage' => app()->getLocale(), 'publisher' => ['@id' => url('/').'#marque']];
    }

    /** @param Collection<int, bool> $available */
    public static function product(Product $product, Collection $available, Site $site): array
    {
        $url = route('product', ['slug' => $product->slug]);
        $prices = $product->variants->map(fn ($variant) => $product->reduced($variant->price))->whenEmpty(fn ($list) => $list->push($product->reduced()));
        $offer = [
            'priceCurrency' => 'TND',
            'availability' => 'https://schema.org/'.($available->contains(true) ? 'InStock' : 'OutOfStock'),
            'itemCondition' => 'https://schema.org/NewCondition',
            'url' => $url,
            'seller' => ['@type' => 'Organization', 'name' => 'Be Collection'],
        ];
        $offer += $prices->min() === $prices->max()
            ? ['@type' => 'Offer', 'price' => $prices->min() / 1000]
            : ['@type' => 'AggregateOffer', 'lowPrice' => $prices->min() / 1000, 'highPrice' => $prices->max() / 1000, 'offerCount' => $prices->count()];
        if ($promotion = $product->promotion()) {
            $offer['priceValidUntil'] = $promotion->ends_at->toDateString();
        }
        if ($site->legalPublished()) {
            $offer['hasMerchantReturnPolicy'] = [
                '@type' => 'MerchantReturnPolicy', 'applicableCountry' => 'TN', 'returnPolicyCategory' => 'https://schema.org/MerchantReturnFiniteReturnWindow',
                'merchantReturnDays' => 10, 'returnFees' => 'https://schema.org/ReturnFeesCustomerResponsibility', 'merchantReturnLink' => route('page', ['page' => 'livraison-retours']),
            ];
        }

        return array_filter([
            '@type' => 'Product',
            'name' => $product->t('name'),
            'description' => $product->t('description') ?: null,
            'image' => $product->images->map(fn ($image) => url('/storage/'.$image->path))->all(),
            'sku' => (string) $product->id,
            'category' => $product->category->t('name'),
            'brand' => ['@type' => 'Brand', 'name' => 'Be Collection'],
            'offers' => $offer,
        ]);
    }

    /** @param array<string, string> $steps Nom => adresse */
    public static function breadcrumb(array $steps): array
    {
        return ['@type' => 'BreadcrumbList', 'itemListElement' => collect($steps)->map(fn (string $url, string $name) => ['name' => $name, 'item' => $url])->values()
            ->map(fn (array $step, int $i) => ['@type' => 'ListItem', 'position' => $i + 1, ...$step])->all()];
    }

    public static function store(Store $store): array
    {
        return array_filter([
            '@type' => 'ClothingStore',
            'name' => $store->name,
            'url' => route('stores'),
            'image' => asset('img/partage.png'),
            'telephone' => $store->phone,
            'address' => array_filter(['@type' => 'PostalAddress', 'streetAddress' => $store->address, 'addressLocality' => $store->city, 'addressCountry' => 'TN']),
            'parentOrganization' => ['@id' => url('/').'#marque'],
        ]);
    }

    /** @param array<int, array{0: string, 1: string}> $questions */
    public static function faq(array $questions): array
    {
        return ['@type' => 'FAQPage', 'mainEntity' => array_map(fn (array $q) => ['@type' => 'Question', 'name' => $q[0], 'acceptedAnswer' => ['@type' => 'Answer', 'text' => $q[1]]], $questions)];
    }

    public static function script(array $graph): string
    {
        return json_encode(['@context' => 'https://schema.org', '@graph' => $graph], JSON_HEX_TAG | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
    }
}
