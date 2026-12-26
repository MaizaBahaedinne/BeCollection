{!! '<'.'?xml version="1.0" encoding="UTF-8"?'.'>' !!}
<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9" xmlns:xhtml="http://www.w3.org/1999/xhtml">
@foreach ($pages as $page)
@foreach (['fr', 'ar', 'en'] as $locale)
<url><loc>{{ route($page[0], [...$page[1], 'locale' => $locale]) }}</loc>@if ($page[2] ?? null)<lastmod>{{ $page[2] }}</lastmod>@endif

@foreach (['fr', 'ar', 'en'] as $l)<xhtml:link rel="alternate" hreflang="{{ $l }}" href="{{ route($page[0], [...$page[1], 'locale' => $l]) }}"/>@endforeach
</url>
@endforeach
@endforeach
</urlset>
