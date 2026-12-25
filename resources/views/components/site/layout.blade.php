@props(['title' => null, 'description' => null, 'index' => true, 'over' => false])
@php
    $locale = app()->getLocale();
    $route = request()->route();
    $url = fn ($l) => route($route->getName(), [...$route->parameters(), 'locale' => $l]);
    $page = request()->integer('page');
    $suffix = $page > 1 ? "?page=$page" : '';
    $count = app(App\Services\Cart::class)->count();
    $departments = [...__('site.audiences'), 'accessoires' => __('site.accessories')];
    $languages = ['fr' => ['FR', 'Français'], 'ar' => ['ع', 'العربية'], 'en' => ['EN', 'English']];
    $forYou = App\Models\Mockup::where('is_active', true)->exists();
    $shops = App\Models\Store::where('is_active', true)->orderBy('position')->orderBy('name')->limit(4)->get();
    $v = fn ($file) => asset($file).'?v='.filemtime(public_path($file));
@endphp
<!DOCTYPE html>
<html lang="{{ $locale }}" dir="{{ $locale === 'ar' ? 'rtl' : 'ltr' }}">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>{{ $title ? "$title | Be Collection" : 'Be Collection | '.__('site.tagline') }}</title>
<meta name="description" content="{{ $description ?: __('site.meta') }}">
@if ($index)
<link rel="canonical" href="{{ $url($locale).$suffix }}">
@foreach (['fr', 'ar', 'en'] as $l)
<link rel="alternate" hreflang="{{ $l }}" href="{{ $url($l).$suffix }}">
@endforeach
<link rel="alternate" hreflang="x-default" href="{{ $url('fr').$suffix }}">
@else
<meta name="robots" content="noindex">
@endif
<link rel="icon" href="{{ asset('img/logo-b.png') }}">
<link rel="stylesheet" href="{{ $v('css/fonts.css') }}">
<link rel="stylesheet" href="{{ $v('css/site.css') }}">
{{ $head ?? '' }}
</head>
<body>
<a class="skip" href="#contenu">{{ __('site.skip') }}</a>
<x-site.symbols />
<header @class(['over' => $over])>
<button class="icon menu" type="button" aria-expanded="false" aria-controls="menu" aria-label="{{ __('site.menu') }}"><svg aria-hidden="true"><use href="#i-menu"/></svg></button>
<a class="logo mask" href="{{ route('home') }}" aria-label="Be Collection, {{ __('site.home') }}"></a>
<nav id="menu" aria-label="{{ __('site.departments') }}">
@foreach ($departments as $d => $label)
<a href="{{ route('department', ['department' => $d]) }}" @if ($route->parameter('department') === $d) aria-current="page" @endif>{{ $label }}</a>
@endforeach
@if ($forYou)<a href="{{ route('for-you') }}" lang="en" @if (str_starts_with($route->getName(), 'for-you')) aria-current="page" @endif>For You</a>@endif
</nav>
<div class="tools">
<a class="icon pin" href="{{ route('stores') }}" aria-label="{{ __('site.stores') }}" title="{{ __('site.stores') }}"><svg aria-hidden="true"><use href="#i-pin"/></svg></a>
<details class="langs">
<summary class="icon" title="{{ __('site.language') }}"><svg aria-hidden="true"><use href="#i-globe"/></svg><span class="sr">{{ __('site.language') }} : </span>{{ $languages[$locale][0] }}</summary>
<ul>
@foreach ($languages as $l => [$short, $name])
<li><a href="{{ $url($l).$suffix }}" lang="{{ $l }}" hreflang="{{ $l }}" @if ($l === $locale) aria-current="true" @endif>{{ $name }}</a></li>
@endforeach
</ul>
</details>
<a class="icon" href="{{ route('account') }}" aria-label="{{ __('account.title') }}" title="{{ __('account.title') }}"><svg aria-hidden="true"><use href="#i-user"/></svg></a>
<a class="icon" href="{{ route('cart') }}" aria-label="{{ __('site.cart') }} ({{ $count }})" title="{{ __('site.cart') }}"><svg aria-hidden="true"><use href="#i-bag"/></svg>@if ($count)<span>{{ $count }}</span>@endif</a>
</div>
</header>
<main id="contenu">{{ $slot }}</main>
<footer>
<div class="foot">
<div class="be" role="img" aria-label="Be Collection"><i class="b mask"></i><i class="e mask"></i></div>
<nav aria-labelledby="f-shop">
<h2 id="f-shop">{{ __('site.items') }}</h2>
<ul>
@foreach ($departments as $d => $label)
<li><a href="{{ route('department', ['department' => $d]) }}">{{ $label }}</a></li>
@endforeach
@if ($forYou)<li><a href="{{ route('for-you') }}" lang="en">For You</a></li>@endif
<li><a href="{{ route('catalog') }}">{{ __('site.all_items') }}</a></li>
</ul>
</nav>
<div>
<h2>{{ __('site.stores') }}</h2>
<ul>
@foreach ($shops as $shop)
<li>{{ $shop->name }}@if ($shop->phone)<br><a href="tel:{{ preg_replace('/[^0-9+]/', '', $shop->phone) }}"><bdi dir="ltr">{{ $shop->phone }}</bdi></a>@endif</li>
@endforeach
<li><a class="u" href="{{ route('stores') }}">{{ __('site.find_store') }}</a></li>
</ul>
</div>
<div>
<h2>{{ __('site.delivery_pickup') }}</h2>
<p>{{ __('site.delivery_text') }}</p>
<p>{{ __('site.pickup_text') }}</p>
</div>
</div>
<p class="copy">© {{ now()->year }} Be Collection</p>
</footer>
<script src="{{ $v('js/site.js') }}" defer></script>
</body>
</html>
