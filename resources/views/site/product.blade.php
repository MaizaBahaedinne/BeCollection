<x-site.layout :title="$product->t('seo_title') ?: $product->t('name')" :description="$product->t('seo_description') ?: Str::limit($product->t('description'), 160)">
<section class="product page">
<div class="photos">
@forelse ($product->images as $image)<x-site.picture :product="$product" :image="$image" :lazy="! $loop->first" />@empty<x-site.picture :product="$product" />@endforelse
</div>
<div class="buy">
<h1>{{ $product->t('name') }}</h1>
<p class="price"><bdi id="price">{{ App\Support\Money::format($product->price) }}</bdi></p>
@if ($available->contains(true))
<form method="post" action="{{ route('cart.add') }}">
@csrf
@foreach ($product->variants->groupBy('color_id') as $variants)
<fieldset>
<legend>{{ $variants->first()->color?->t('name') ?? __('site.no_color') }}</legend>
<div class="sizes">
@foreach ($variants as $variant)
<label><input type="radio" name="variant_id" value="{{ $variant->id }}" required @disabled(! $available[$variant->id]) @checked(old('variant_id') == $variant->id)
 data-price="{{ App\Support\Money::format($variant->price ?? $product->price) }}" data-stores="{{ $stores[$variant->id]->pluck('name')->join(', ') }}"><span>{{ $variant->size ?? __('site.one_size') }}@unless ($available[$variant->id])<span class="sr"> ({{ __('site.sold_out') }})</span>@endunless</span></label>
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
@if ($product->custom_shape && $product->variants->isNotEmpty())<p><a class="u" href="{{ route('for-you.create', ['slug' => $product->slug]) }}">{{ __('site.foryou.this_item') }}</a></p>@endif
@if ($product->t('description'))<div class="text">{!! nl2br(e($product->t('description'))) !!}</div>@endif
<dl><dt>{{ __('site.delivery') }}</dt><dd>{{ __('site.delivery_text') }}</dd><dt>{{ __('site.pickup') }}</dt><dd>{{ __('site.pickup_text') }}</dd></dl>
</div>
</section>
<script src="{{ asset('js/product.js') }}?v={{ filemtime(public_path('js/product.js')) }}" defer></script>
</x-site.layout>
