@props(['product'])
<a href="{{ route('product', ['slug' => $product->slug]) }}"><span class="shot"><x-site.picture :product="$product" />@if ($product->images->count() > 1)<x-site.picture :product="$product" :image="$product->images[1]" class="second" aria-hidden="true" />@endif</span><b>{{ $product->t('name') }}</b><bdi>{{ App\Support\Money::format($product->price) }}</bdi></a>
