<x-site.layout :over="true" :schema="[App\Support\Schema::organization(app(App\Services\Site::class)), App\Support\Schema::website()]">
<nav class="wall" aria-label="{{ __('site.departments') }}">
@foreach (['homme', 'femme', 'enfant', 'accessoires'] as $d)
<a href="{{ route('department', ['department' => $d]) }}" @class(['open' => $loop->first])>
<img src="{{ asset("img/accueil/$d.webp") }}" alt="" @if (! $loop->first) loading="lazy" @else fetchpriority="high" @endif>
<span class="big">{{ $d === 'accessoires' ? __('site.accessories') : __("site.audiences.$d") }}</span>
<span class="side" aria-hidden="true">{{ $d === 'accessoires' ? __('site.accessories') : __("site.audiences.$d") }}</span>
</a>
@endforeach
</nav>
<section class="say">
<h1>{{ __('site.tagline') }}</h1>
<a class="btn" href="{{ route('catalog') }}">{{ __('site.see_items') }}</a>
</section>
@if ($products->isNotEmpty())
<section class="latest">
<h2>{{ __('site.latest') }}</h2>
<div class="strip" tabindex="0" role="group" aria-label="{{ __('site.latest') }}">@foreach ($products as $product)<x-site.card :product="$product" />@endforeach</div>
</section>
@endif
<section class="how">
<img src="{{ asset('img/exemple/magasin.jpg') }}" alt="" loading="lazy">
<div>
<h2>{{ __('site.how') }}</h2>
<p><b>{{ __('site.delivery') }}</b>{{ __('site.delivery_text') }}</p>
<p><b>{{ __('site.pickup') }}</b>{{ __('site.pickup_text') }}</p>
<p><a class="u" href="{{ route('stores') }}">{{ __('site.stores') }}</a></p>
</div>
</section>
</x-site.layout>
