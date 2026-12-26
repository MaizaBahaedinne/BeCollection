@props(['title' => null, 'description' => null, 'index' => true, 'over' => false, 'image' => null, 'type' => 'website', 'schema' => [], 'track' => []])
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
    $promos = app(App\Services\Promotions::class)->any();
    $shops = App\Models\Store::where('is_active', true)->orderBy('position')->orderBy('name')->limit(4)->get();
    $site = app(App\Services\Site::class);
    // Pages dont l'adresse contient un secret.
    $secret = in_array($route->getName(), ['order', 'for-you.request', 'account.reset'], true);
    $tracking = $route->getName() === 'account.reset' ? null : array_filter(['meta' => $site->get('meta_pixel_id'), 'ga' => $site->get('ga4_id')]);
    $heading = $title ? "$title | Be Collection" : 'Be Collection | '.__('site.tagline');
    $summary = $description ?: __('site.meta');
    $v = fn ($file) => asset($file).'?v='.filemtime(public_path($file));
@endphp
<!DOCTYPE html>
<html lang="{{ $locale }}" dir="{{ $locale === 'ar' ? 'rtl' : 'ltr' }}">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>{{ $heading }}</title>
<meta name="description" content="{{ $summary }}">
@if ($secret)<meta name="referrer" content="origin">@endif
@if ($index)
<link rel="canonical" href="{{ $url($locale).$suffix }}">
@foreach (['fr', 'ar', 'en'] as $l)
<link rel="alternate" hreflang="{{ $l }}" href="{{ $url($l).$suffix }}">
@endforeach
<link rel="alternate" hreflang="x-default" href="{{ $url('fr').$suffix }}">
<meta property="og:type" content="{{ $type }}">
<meta property="og:site_name" content="Be Collection">
<meta property="og:title" content="{{ $title ?: $heading }}">
<meta property="og:description" content="{{ $summary }}">
<meta property="og:url" content="{{ $url($locale).$suffix }}">
<meta property="og:image" content="{{ $image ?: asset('img/partage.png') }}">
<meta property="og:locale" content="{{ ['fr' => 'fr_FR', 'ar' => 'ar_TN', 'en' => 'en_US'][$locale] }}">
<meta name="twitter:card" content="summary_large_image">
@if ($schema)<script type="application/ld+json">{!! App\Support\Schema::script($schema) !!}</script>@endif
@else
<meta name="robots" content="noindex">
@endif
@if ($site->get('google_verification'))<meta name="google-site-verification" content="{{ $site->get('google_verification') }}">@endif
@if ($site->get('meta_verification'))<meta name="facebook-domain-verification" content="{{ $site->get('meta_verification') }}">@endif
<link rel="icon" type="image/png" sizes="192x192" href="{{ asset('img/icone.png') }}">
<link rel="apple-touch-icon" href="{{ asset('img/icone.png') }}">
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
@if ($promos)<a href="{{ route('promotions') }}" @if ($route->getName() === 'promotions') aria-current="page" @endif>{{ __('promo.title') }}</a>@endif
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
@if ($promos)<li><a href="{{ route('promotions') }}">{{ __('promo.title') }}</a></li>@endif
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
<div class="copy">
<p>© {{ now()->year }} Be Collection</p>
<ul>
<li><a href="{{ route('faq') }}">{{ __('pages.faq.title') }}</a></li>
@if ($site->legalPublished())
@foreach (App\Http\Controllers\Site\PageController::LEGAL as $legal)<li><a href="{{ route('page', ['page' => $legal]) }}">{{ __("pages.$legal.title") }}</a></li>@endforeach
@endif
@if ($tracking)<li><button type="button" id="consent-open">{{ __('pages.cookies.manage') }}</button></li>@endif
</ul>
@if ($site->get('contact_phone') || $site->get('contact_email'))
<ul>
@if ($site->get('contact_phone'))<li><a href="tel:{{ preg_replace('/[^0-9+]/', '', $site->get('contact_phone')) }}"><bdi dir="ltr">{{ $site->get('contact_phone') }}</bdi></a></li>@endif
@if ($site->get('contact_email'))<li><a href="mailto:{{ $site->get('contact_email') }}">{{ $site->get('contact_email') }}</a></li>@endif
</ul>
@endif
@php($social = array_filter(['Instagram' => $site->get('instagram'), 'Facebook' => $site->get('facebook'), 'TikTok' => $site->get('tiktok')]))
@if ($social)<ul>@foreach ($social as $name => $link)<li><a href="{{ $link }}" rel="noopener">{{ $name }}</a></li>@endforeach</ul>@endif
</div>
</footer>
<script src="{{ $v('js/site.js') }}" defer></script>
@if ($tracking)
<section id="consent" class="consent" aria-label="{{ __('pages.cookies.title') }}" hidden>
<p>{{ __('pages.cookies.text') }} @if ($site->legalPublished())<a class="u" href="{{ route('page', ['page' => 'confidentialite']) }}">{{ __('pages.confidentialite.title') }}</a>@endif</p>
<div><button type="button" class="btn alt" data-answer="no">{{ __('pages.cookies.no') }}</button><button type="button" class="btn alt" data-answer="yes">{{ __('pages.cookies.yes') }}</button></div>
</section>
<script type="application/json" id="tracking">{!! json_encode([...$tracking, 'private' => $secret, 'url' => $secret ? url("/$locale/suivi") : null, 'events' => [...$track, ...session('track', [])]], JSON_HEX_TAG | JSON_THROW_ON_ERROR) !!}</script>
<script src="{{ $v('js/tracking.js') }}" defer></script>
@endif
</body>
</html>
