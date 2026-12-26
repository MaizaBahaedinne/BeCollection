@php
    use App\Support\Schema;
    $name = $product->t('name');
    $summary = $product->t('seo_description') ?: Str::limit($product->t('description'), 155) ?: __('pages.product_meta', ['name' => $name, 'price' => App\Support\Money::format($product->reduced())]);
    $photo = $product->images->first();
    $promotion = $product->promotion();
@endphp
<x-site.layout :title="$product->t('seo_title') ?: $name" :description="$summary" type="product" :image="$photo ? url('/storage/'.$photo->path) : null"
 :schema="[Schema::product($product, $available, app(App\Services\Site::class)), Schema::breadcrumb(['Be Collection' => route('home'), $product->category->t('name') => route('category', ['slug' => $product->category->slug]), $name => url()->current()])]"
 :track="[App\Support\Track::product('view_item', $product, $product->reduced())]">
<section class="product page">
<div class="photos">
@forelse ($product->images as $image)<x-site.picture :product="$product" :image="$image" :lazy="! $loop->first" />@empty<x-site.picture :product="$product" />@endforelse
</div>
<div class="buy">
<h1>{{ $product->t('name') }}</h1>
<p class="price">@if ($promotion)<span class="sr">{{ __('promo.old_price') }}</span><s><bdi id="old-price">{{ App\Support\Money::format($product->price) }}</bdi></s> @endif<bdi id="price">{{ App\Support\Money::format($product->reduced()) }}</bdi>@if ($promotion) <mark><bdi dir="ltr">-{{ $promotion->percent }} %</bdi></mark>@endif</p>
@if ($promotion)<p class="until">{{ __('promo.until', ['date' => $promotion->ends_at->format('d/m/Y')]) }}</p>@endif
@if ($available->contains(true))
<form method="post" action="{{ route('cart.add') }}">
@csrf
@foreach ($product->variants->groupBy('color_id') as $variants)
<fieldset>
<legend>{{ $variants->first()->color?->t('name') ?? __('site.no_color') }}</legend>
<div class="sizes">
@foreach ($variants as $variant)
<label><input type="radio" name="variant_id" value="{{ $variant->id }}" required @disabled(! $available[$variant->id]) @checked(old('variant_id') == $variant->id)
 data-price="{{ App\Support\Money::format($product->reduced($variant->price)) }}" data-old="{{ App\Support\Money::format($variant->price ?? $product->price) }}" data-stores="{{ $stores[$variant->id]->pluck('name')->join(', ') }}"><span>{{ $variant->size ?? __('site.one_size') }}@unless ($available[$variant->id])<span class="sr"> ({{ __('site.sold_out') }})</span>@endunless</span></label>
@endforeach
</div>
</fieldset>
@endforeach
<p id="in-store" aria-live="polite" data-label="{{ __('site.in_store') }}">{{ __('site.choose') }}</p>
@foreach ($errors->all() as $error)<p class="error" role="alert">{{ $error }}</p>@endforeach
<div class="field qty"><label for="quantity">{{ __('site.quantity') }}</label><input id="quantity" name="quantity" type="number" min="1" max="20" value="{{ old('quantity', 1) }}" required></div>
<button class="btn">{{ __('site.add') }}</button>
</form>
@else
<p><b>{{ __('site.sold_out') }}</b></p>
@endif
@if ($product->t('description'))<div class="text">{!! nl2br(e($product->t('description'))) !!}</div>@endif
<dl><dt>{{ __('site.delivery') }}</dt><dd>{{ __('site.delivery_text') }}</dd><dt>{{ __('site.pickup') }}</dt><dd>{{ __('site.pickup_text') }}</dd></dl>
</div>
</section>
<script src="{{ asset('js/product.js') }}?v={{ filemtime(public_path('js/product.js')) }}" defer></script>
</x-site.layout>
