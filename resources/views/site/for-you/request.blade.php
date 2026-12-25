@php
    use App\Enums\CustomStatus;
    $money = fn ($x) => App\Support\Money::format($x);
@endphp
<x-site.layout :title="__('site.foryou.request', ['number' => $custom->number])" :index="false">
<x-slot:head><link rel="stylesheet" href="{{ asset('css/for-you.css') }}?v={{ filemtime(public_path('css/for-you.css')) }}"></x-slot:head>
<x-site.mockups />
<section class="for-you page">
<h1>{{ __('site.foryou.request', ['number' => $custom->number]) }}</h1>
<div class="preview">
@foreach ($custom->sides() as $side)
@if (count($custom->sides()) === 1 || collect($custom->design)->contains('side', $side))
<x-site.stage :mockup="$custom" :color="$custom->color_hex" :side="$side" :layers="$custom->layers()" role="img" :aria-label="__('site.foryou.'.$side)" />
@endif
@endforeach
<p>{{ __('site.foryou.preview_note') }}</p>
</div>
<div>
<p><b>{{ __('site.foryou.statuses.'.$custom->status->value) }}</b></p>
@error('answer')<p class="error" role="alert">{{ $message }}</p>@enderror
@if ($custom->price !== null)
<div class="quote">
<p class="sum total"><span>{{ __('site.foryou.price') }}</span><bdi>{{ $money($custom->price) }}</bdi></p>
@if ($custom->deposit)<p class="sum"><span>{{ $custom->deposit_paid_at ? __('site.foryou.deposit_paid') : __('site.foryou.deposit') }}</span><bdi>{{ $money($custom->deposit) }}</bdi></p>@endif
@if ($custom->reply)<p>{!! nl2br(e($custom->reply)) !!}</p>@endif
@if ($custom->status === CustomStatus::Quoted)
<form method="post" action="{{ route('for-you.answer', ['token' => $custom->token]) }}">
@csrf
<input type="hidden" name="price" value="{{ $custom->price }}"><input type="hidden" name="deposit" value="{{ $custom->deposit }}">
<button class="btn" name="answer" value="accept">{{ __('site.foryou.accept') }}</button>
<button class="link" name="answer" value="refuse">{{ __('site.foryou.refuse') }}</button>
</form>
@endif
</div>
@endif
<p style="margin-block:24px">{{ __('site.foryou.keep') }}</p>
<dl class="facts">
<dt>{{ __('site.foryou.item') }}</dt><dd>{{ collect([$custom->product_name, $custom->color, $custom->size])->filter()->join(', ') }}</dd>
<dt>{{ __('site.quantity') }}</dt><dd>{{ $custom->quantity }}</dd>
</dl>
<x-site.claim type="custom" :record="$custom" />
</div>
</section>
<script src="{{ asset('js/for-you.js') }}?v={{ filemtime(public_path('js/for-you.js')) }}" defer></script>
</x-site.layout>
