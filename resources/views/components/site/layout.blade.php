@props(['title' => null, 'description' => null, 'index' => true, 'over' => false])
@php
    $locale = app()->getLocale();
    $route = request()->route();
    $url = fn ($l) => route($route->getName(), [...$route->parameters(), 'locale' => $l]);
    $page = request()->integer('page');
    $suffix = $page > 1 ? "?page=$page" : '';
    $count = app(App\Services\Cart::class)->count();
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
</head>
<body>
<a class="skip" href="#contenu">{{ __('site.skip') }}</a>
<x-site.symbols />
<header @class(['over' => $over])>
<a class="logo mask" href="{{ route('home') }}" aria-label="Be Collection, {{ __('site.home') }}"></a>
<nav aria-label="{{ __('site.departments') }}">
@foreach (['femme', 'homme', 'enfant', 'accessoires'] as $d)
<a href="{{ route('department', ['department' => $d]) }}" @if ($route->parameter('department') === $d) aria-current="page" @endif>{{ $d === 'accessoires' ? __('site.accessories') : __("site.audiences.$d") }}</a>
@endforeach
</nav>
<div class="tools">
@foreach (['fr' => 'FR', 'ar' => 'عربي', 'en' => 'EN'] as $l => $label)
@if ($l !== $locale)<a href="{{ $url($l).$suffix }}" lang="{{ $l }}" hreflang="{{ $l }}">{{ $label }}</a>@endif
@endforeach
<a href="{{ route('cart') }}">{{ __('site.cart') }} ({{ $count }})</a>
</div>
</header>
<main id="contenu">{{ $slot }}</main>
<footer>
<nav aria-label="{{ __('site.footer') }}"><a href="{{ route('catalog') }}">{{ __('site.all_items') }}</a><a href="{{ route('stores') }}">{{ __('site.stores') }}</a></nav>
<div class="be" role="img" aria-label="Be Collection"><i class="b mask"></i><i class="e mask"></i></div>
</footer>
<script src="{{ $v('js/site.js') }}" defer></script>
</body>
</html>
