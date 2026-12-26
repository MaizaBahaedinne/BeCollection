<x-site.layout :title="$title" :description="$title.'. '.__('site.meta')" :index="$published">
<section class="block page prose">
<h1>{{ $title }}</h1>
@unless ($published)<p class="notice">{{ __('pages.draft') }}</p>@endunless
@foreach ($sections as [$heading, $paragraphs])
<h2>{{ $heading }}</h2>
@foreach ($paragraphs as $paragraph)<p>{{ $paragraph }}</p>@endforeach
@endforeach
</section>
</x-site.layout>
