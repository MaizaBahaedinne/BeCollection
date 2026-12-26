<x-site.layout :title="$title" :description="__('pages.listing_meta', ['title' => $title])" :schema="[App\Support\Schema::breadcrumb(['Be Collection' => route('home'), $title => url()->current()])]">
<section class="block page">
<h1>{{ $title }}</h1>
@if ($categories->isNotEmpty())
<nav class="filters" aria-label="{{ __('site.categories') }}">
<a href="{{ route('catalog') }}" @if (request()->routeIs('catalog')) aria-current="page" @endif>{{ __('site.everything') }}</a>
@foreach ($categories as $category)<a href="{{ route('category', ['slug' => $category->slug]) }}" @if ($current?->is($category)) aria-current="page" @endif>{{ $category->t('name') }}</a>@endforeach
</nav>
@endif
@if ($products->isEmpty())
<p>{{ __('site.no_items') }}</p>
@else
<div class="grid">@foreach ($products as $product)<x-site.card :product="$product" />@endforeach</div>
@endif
@if ($products->hasPages())
<nav class="filters pages">
@if ($products->previousPageUrl())<a rel="prev" href="{{ $products->previousPageUrl() }}">{{ __('site.previous') }}</a>@endif
@if ($products->nextPageUrl())<a rel="next" href="{{ $products->nextPageUrl() }}">{{ __('site.next') }}</a>@endif
</nav>
@endif
</section>
</x-site.layout>
