<x-site.layout title="For You" :description="__('site.foryou.intro')">
<section class="block page">
<h1 lang="en">For You</h1>
<p style="max-width:60ch;margin-bottom:48px">{{ __('site.foryou.intro') }}</p>
@if ($products->isEmpty())
<p>{{ __('site.foryou.none') }}</p>
@else
<div class="grid">
@foreach ($products as $product)
<a href="{{ route('for-you.create', ['slug' => $product->slug]) }}"><span class="shot"><x-site.picture :product="$product" /></span><b>{{ $product->t('name') }}</b></a>
@endforeach
</div>
@endif
</section>
</x-site.layout>
