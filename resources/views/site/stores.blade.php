<x-site.layout :title="__('site.stores')" :description="__('pages.stores_meta', ['stores' => $stores->map(fn ($s) => $s->city ?: $s->name)->unique()->join(', ')])" :schema="$stores->map(fn ($s) => App\Support\Schema::store($s))->all()">
<section class="block page">
<h1>{{ __('site.stores') }}</h1>
@forelse ($stores as $store)
<article class="store">
<h2>{{ $store->name }}</h2>
<div>
@if ($store->address || $store->city)<p>{{ collect([$store->address, $store->city])->filter()->join(', ') }}</p>
<p><a class="u" href="https://www.google.com/maps/search/?api=1&query={{ urlencode("Be Collection $store->address $store->city Tunisie") }}" rel="noopener">{{ __('site.map') }}</a></p>@endif
@if ($store->phone)<p><a class="u" href="tel:{{ preg_replace('/[^0-9+]/', '', $store->phone) }}"><bdi dir="ltr">{{ $store->phone }}</bdi></a></p>@endif
</div>
<div>
@if ($store->opening_hours)<h3>{{ __('site.hours') }}</h3><p>{!! nl2br(e($store->opening_hours)) !!}</p>@endif
@if ($store->pickup_enabled)<p>{{ __('site.pickup') }}</p>@endif
</div>
</article>
@empty
<p>{{ __('site.no_stores') }}</p>
@endforelse
</section>
</x-site.layout>
