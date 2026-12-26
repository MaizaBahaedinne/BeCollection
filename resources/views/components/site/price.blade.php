@props(['product'])
@php($promotion = $product->promotion())
@if ($promotion)
<span class="deal"><span class="sr">{{ __('promo.old_price') }}</span><s><bdi>{{ App\Support\Money::format($product->price) }}</bdi></s> <bdi>{{ App\Support\Money::format($product->reduced()) }}</bdi> <mark><bdi dir="ltr">-{{ $promotion->percent }} %</bdi></mark></span>
@else
<bdi>{{ App\Support\Money::format($product->price) }}</bdi>
@endif
