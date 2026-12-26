@php
    $money = fn ($x) => App\Support\Money::format($x);
    ['subtotal' => $subtotal, 'discount' => $discount, 'fee' => $fee, 'code' => $code] = (array) $totals;
    $goods = $subtotal - $discount;
@endphp
<x-site.layout :title="__('site.checkout')" :index="false" :track="[App\Support\Track::event('begin_checkout', $goods, $items->map(fn ($i) => App\Support\Track::item($i->variant->product_id, $i->variant->product->t('name', 'fr'), $i->variant->finalPrice(), $i->quantity))->values()->all())]">
<section class="checkout page">
<form method="post" action="{{ route('checkout.store') }}" novalidate>
@csrf
<input type="hidden" name="shown[delivery]" value="{{ $goods + $fee }}"><input type="hidden" name="shown[pickup]" value="{{ $goods }}">
<h1>{{ __('site.checkout') }}</h1>
@if ($totals->error && ! $errors->has('order'))<p class="error" role="alert">{{ $totals->error }}</p>@endif
@error('order')<p class="error" role="alert">{{ $message }}</p>@enderror
<fieldset class="mode">
<legend>{{ __('site.mode') }}</legend>
<label><input type="radio" name="fulfilment" value="delivery" @checked(old('fulfilment', 'delivery') === 'delivery')><span><b>{{ __('site.delivery') }}</b>{{ __('site.delivery_text') }}</span></label>
<label><input type="radio" name="fulfilment" value="pickup" id="pickup" @checked(old('fulfilment') === 'pickup') @disabled($stores->isEmpty())><span><b>{{ __('site.pickup') }}</b>{{ $stores->isEmpty() ? __('site.no_pickup') : __('site.pickup_text') }}</span></label>
</fieldset>
<div class="if-pickup">
<x-site.field name="pickup_store_id" :label="__('site.store')"><select id="pickup_store_id" name="pickup_store_id"><option value="">{{ __('site.choose_one') }}</option>@foreach ($stores as $store)<option value="{{ $store->id }}" @selected(old('pickup_store_id') == $store->id)>{{ collect([$store->name, $store->city])->filter()->join(', ') }}</option>@endforeach</select></x-site.field>
</div>
<h2>{{ __('site.details') }}</h2>
<x-site.field name="customer_name" :value="$customer?->name" :label="__('site.name')" autocomplete="name" maxlength="255" />
<x-site.field name="phone" :value="$customer?->phone" :label="__('site.phone')" type="tel" autocomplete="tel" :help="__('site.phone_help')" />
<x-site.field name="email" :value="$customer?->email" :label="__('site.email')" :help="App\Services\ShopMailer::ready() ? __('mail.help') : null" type="email" autocomplete="email" />
<div class="if-delivery">
<x-site.field name="governorate" :label="__('site.governorate')"><select id="governorate" name="governorate"><option value="">{{ __('site.choose_one') }}</option>@foreach ($governorates as $g)<option @selected(old('governorate', $customer?->governorate) === $g)>{{ $g }}</option>@endforeach</select></x-site.field>
<x-site.field name="city" :value="$customer?->city" :label="__('site.city')" autocomplete="address-level2" />
<x-site.field name="address" :value="$customer?->address" :label="__('site.address')" autocomplete="street-address" />
</div>
<x-site.field name="note" :label="__('site.note')"><textarea id="note" name="note" rows="3" maxlength="1000">{{ old('note') }}</textarea></x-site.field>
@if (app(App\Services\Site::class)->legalPublished())<p style="margin-bottom:24px">{{ __('pages.accept') }} <a class="u" href="{{ route('page', ['page' => 'conditions-de-vente']) }}" target="_blank">{{ __('pages.conditions-de-vente.title') }}</a></p>@endif
<button class="btn">{{ __('site.place_order') }}</button>
</form>
<aside>
<h2>{{ __('site.summary') }}</h2>
<ul class="lines">@foreach ($items as $item)<li><div class="what"><x-site.line :variant="$item->variant" /><span>{{ __('site.quantity') }} : {{ $item->quantity }}</span></div><bdi>{{ $money($item->total) }}</bdi></li>@endforeach</ul>
<p class="sum"><span>{{ __('site.subtotal') }}</span><bdi>{{ $money($subtotal) }}</bdi></p>
@if ($discount)<p class="sum"><span>{{ __('promo.discount', ['code' => $code->code]) }}</span><bdi>{{ App\Support\Money::minus($discount) }}</bdi></p>@endif
<p class="sum"><span>{{ __('site.shipping') }}</span><bdi class="if-delivery">{{ $fee ? $money($fee) : __('site.free') }}</bdi><bdi class="if-pickup">{{ __('site.free') }}</bdi></p>
@if ($code && ! $discount)<p class="if-delivery" style="margin-bottom:16px">{{ __('promo.free_shipping', ['code' => $code->code]) }}</p>@endif
<p class="sum total if-delivery"><span>{{ __('site.total_delivery') }}</span><bdi>{{ $money($goods + $fee) }}</bdi></p>
<p class="sum total if-pickup"><span>{{ __('site.total_pickup') }}</span><bdi>{{ $money($goods) }}</bdi></p>
</aside>
</section>
</x-site.layout>
