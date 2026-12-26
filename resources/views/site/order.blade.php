@php($money = fn ($x) => App\Support\Money::format($x))
<x-site.layout :title="__('site.thanks')" :index="false">
<section class="block page narrow">
<h1>{{ __('site.thanks') }}</h1>
@if ($order->status === App\Enums\OrderStatus::New)<p>{{ __('site.call') }}</p>@endif
<dl class="facts">
<dt>{{ __('site.order_number') }}</dt><dd><bdi>{{ $order->number }}</bdi></dd>
<dt>{{ __('site.order_status') }}</dt><dd>{{ __('site.statuses.'.$order->status->value) }}</dd>
@if ($order->pickupStore)<dt>{{ __('site.pickup_at') }}</dt><dd>{{ collect([$order->pickupStore->name, $order->pickupStore->address, $order->pickupStore->city])->filter()->join(', ') }}</dd>@endif
</dl>
<ul class="lines">@foreach ($order->items as $item)<li><div class="what"><x-site.line :variant="$item->variant" /><span>{{ __('site.quantity') }} : {{ $item->quantity }}</span></div><bdi>{{ $money($item->unit_price * $item->quantity) }}</bdi></li>@endforeach</ul>
@if ($order->discount)<p class="sum"><span>{{ __('promo.discount', ['code' => $order->promo_code]) }}</span><bdi>{{ App\Support\Money::minus($order->discount) }}</bdi></p>@endif
@if ($order->fulfilment === App\Enums\Fulfilment::Delivery)<p class="sum"><span>{{ __('site.shipping') }}</span><bdi>{{ $order->shipping_fee ? $money($order->shipping_fee) : __('site.free') }}</bdi></p>@endif
<p class="sum total"><span>{{ in_array($order->status, [App\Enums\OrderStatus::Completed, App\Enums\OrderStatus::Cancelled, App\Enums\OrderStatus::Returned], true) ? __('site.total') : __('site.to_pay') }}</span><bdi>{{ $money($order->total) }}</bdi></p>
<x-site.claim type="order" :record="$order" />
</section>
</x-site.layout>
