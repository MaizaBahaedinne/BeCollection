<x-site.layout :title="__('pages.faq.title')" :description="__('pages.faq.meta')" :schema="[App\Support\Schema::faq($questions)]">
<section class="block page prose">
<h1>{{ __('pages.faq.title') }}</h1>
@foreach ($questions as [$question, $answer])
<h2>{{ $question }}</h2>
<p>{{ $answer }}</p>
@endforeach
</section>
</x-site.layout>
