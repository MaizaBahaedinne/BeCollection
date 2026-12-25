<x-site.layout title="For You" :description="__('site.foryou.intro')">
<x-slot:head><link rel="stylesheet" href="{{ asset('css/for-you.css') }}?v={{ filemtime(public_path('css/for-you.css')) }}"></x-slot:head>
<x-site.mockups />
<section class="block page">
<h1 lang="en">For You</h1>
<p class="intro">{{ __('site.foryou.intro') }}</p>
@if ($mockups->isEmpty())
<p>{{ __('site.foryou.none') }}</p>
@else
<div class="grid">
@foreach ($mockups as $mockup)
<a href="{{ route('for-you.create', ['slug' => $mockup->slug]) }}"><x-site.stage :mockup="$mockup" :color="$loop->even ? '#ffffff' : '#111111'" /><b>{{ $mockup->t('name') }}</b></a>
@endforeach
</div>
@endif
</section>
</x-site.layout>
