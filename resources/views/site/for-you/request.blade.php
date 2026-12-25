@php
    use App\Enums\CustomStatus;
    $money = fn ($x) => App\Support\Money::format($x);
@endphp
<x-site.layout :title="__('site.foryou.request', ['number' => $custom->number])" :index="false">
<x-slot:head><link rel="stylesheet" href="{{ asset('css/for-you.css') }}?v={{ filemtime(public_path('css/for-you.css')) }}"></x-slot:head>
<section class="for-you page">
<h1>{{ __('site.foryou.request', ['number' => $custom->number]) }}</h1>
<div class="preview">
<x-site.art :shape="$custom->shape" :color="$custom->color_hex" :side="$custom->design['side']" :design="$custom->design" :visual="$custom->visualUrl()" />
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
<dt>{{ __('site.foryou.side') }}</dt><dd>{{ __('site.foryou.'.$custom->design['side']) }}</dd>
@if ($custom->design['text'])<dt>{{ __('site.foryou.text') }}</dt><dd><bdi>{{ $custom->design['text'] }}</bdi></dd>@endif
@if ($custom->motif_name)<dt>{{ __('site.foryou.motif') }}</dt><dd>{{ $custom->motif_name }}</dd>@endif
</dl>
</div>
</section>
<script src="{{ asset('js/for-you.js') }}?v={{ filemtime(public_path('js/for-you.js')) }}" defer></script>
</x-site.layout>
