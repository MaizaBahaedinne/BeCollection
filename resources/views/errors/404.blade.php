@php
    $locale = in_array(request()->segment(1), ['fr', 'ar', 'en'], true) ? request()->segment(1) : 'fr';
    app()->setLocale($locale);
@endphp
<!DOCTYPE html>
<html lang="{{ $locale }}" dir="{{ $locale === 'ar' ? 'rtl' : 'ltr' }}">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<meta name="robots" content="noindex">
<title>{{ __('pages.missing') }} | Be Collection</title>
<link rel="stylesheet" href="{{ asset('css/fonts.css') }}">
<link rel="stylesheet" href="{{ asset('css/site.css') }}">
</head>
<body>
<header><a class="logo mask" href="{{ url("/$locale") }}" aria-label="Be Collection"></a></header>
<main><section class="block page"><h1>{{ __('pages.missing') }}</h1><p style="margin-bottom:24px">{{ __('pages.missing_text') }}</p><a class="btn" href="{{ url("/$locale/articles") }}">{{ __('site.see_items') }}</a></section></main>
</body>
</html>
