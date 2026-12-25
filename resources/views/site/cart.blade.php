<x-site.layout :title="__('site.cart')" :index="false">
<section class="block page narrow">
<h1>{{ __('site.cart') }}</h1>
@if (session('message'))<p role="status"><b>{{ session('message') }}</b></p>@endif
@foreach ($errors->all() as $error)<p class="error" role="alert">{{ $error }}</p>@endforeach
@if ($items->isEmpty())
<p>{{ __('site.empty_cart') }}</p>
<a class="btn" href="{{ route('catalog') }}">{{ __('site.see_items') }}</a>
@else
<ul class="lines">
@foreach ($items as $item)
<li>
<a href="{{ route('product', ['slug' => $item->variant->product->slug]) }}"><x-site.picture :product="$item->variant->product" /></a>
<div class="what"><x-site.line :variant="$item->variant" />
<div class="change">
<form method="post" action="{{ route('cart.update', ['variant' => $item->variant->id]) }}">@csrf<label class="sr" for="q{{ $item->variant->id }}">{{ __('site.quantity') }}</label><input id="q{{ $item->variant->id }}" name="quantity" type="number" min="1" max="20" value="{{ $item->quantity }}"><button class="link">{{ __('site.update') }}</button></form>
<form method="post" action="{{ route('cart.update', ['variant' => $item->variant->id]) }}">@csrf<input type="hidden" name="quantity" value="0"><button class="link">{{ __('site.remove') }}</button></form>
</div></div>
<bdi>{{ App\Support\Money::format($item->total) }}</bdi>
</li>
@endforeach
</ul>
<p class="sum"><span>{{ __('site.subtotal') }}</span><bdi>{{ App\Support\Money::format($subtotal) }}</bdi></p>
<a class="btn" href="{{ route('checkout') }}">{{ __('site.checkout') }}</a>
@endif
</section>
</x-site.layout>
