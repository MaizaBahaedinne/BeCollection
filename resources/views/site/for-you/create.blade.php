@php
    $first = $product->variants->find(old('variant_id')) ?? $product->variants->first();
    $side = old('side', 'front');
    $start = ['text' => old('text', ''), 'font' => old('font', 'bloc'), 'color' => old('text_color', '#ffffff'), 'x' => (int) old('x', 50), 'y' => (int) old('y', 50), 'width' => (int) old('width', 80)];
@endphp
<x-site.layout :title="__('site.foryou.title', ['name' => $product->t('name')])" :description="__('site.foryou.intro')">
<x-slot:head><link rel="stylesheet" href="{{ asset('css/for-you.css') }}?v={{ filemtime(public_path('css/for-you.css')) }}"></x-slot:head>
<form class="for-you page" method="post" action="{{ route('for-you.store', ['slug' => $product->slug]) }}" enctype="multipart/form-data">
@csrf
<h1>{{ __('site.foryou.title', ['name' => $product->t('name')]) }}</h1>
<div class="preview editing">
<x-site.art :shape="$product->custom_shape" :color="$first->color?->hex" :side="$side" :design="$start" :visual="($m = $motifs->find(old('motif_id'))) ? Storage::disk('public')->url($m->path) : null" />
<p>{{ __('site.foryou.preview_note') }}</p>
</div>
<div>
@if ($errors->any())<p class="error" role="alert" style="margin-bottom:24px">{{ __('site.foryou.errors.form') }}</p>@endif
@foreach ($product->variants->groupBy('color_id') as $variants)
<fieldset>
<legend>{{ $variants->first()->color?->t('name') ?? __('site.no_color') }}</legend>
<div class="sizes">
@foreach ($variants as $variant)
<label><input type="radio" name="variant_id" value="{{ $variant->id }}" required data-hex="{{ $variant->color?->hex ?? '#000000' }}" @checked($variant->is($first))><span>{{ $variant->size ?? __('site.one_size') }}</span></label>
@endforeach
</div>
</fieldset>
@endforeach
@error('variant_id')<p class="error">{{ $message }}</p>@enderror
@if ($product->custom_shape->hasBack())
<fieldset>
<legend>{{ __('site.foryou.side') }}</legend>
<div class="sizes">
@foreach (['front', 'back'] as $s)<label><input type="radio" name="side" value="{{ $s }}" @checked($side === $s)><span>{{ __("site.foryou.$s") }}</span></label>@endforeach
</div>
</fieldset>
@else
<input type="hidden" name="side" value="front">
@endif

<h2>{{ __('site.foryou.design') }}</h2>
<x-site.field name="text" :label="__('site.foryou.text')" maxlength="30" dir="auto" :help="__('site.foryou.text_help')" autocomplete="off" />
<fieldset>
<legend>{{ __('site.foryou.font') }}</legend>
<div class="sizes">
@foreach (App\Http\Controllers\Site\ForYouController::FONTS as $f)<label><input type="radio" name="font" value="{{ $f }}" @checked($start['font'] === $f)><span class="f-{{ $f }}">{{ __("site.foryou.fonts.$f") }}</span></label>@endforeach
</div>
</fieldset>
<div class="field"><label for="text_color">{{ __('site.foryou.text_color') }}</label><input id="text_color" name="text_color" type="color" value="{{ $start['color'] }}"></div>
@if ($motifs->isNotEmpty())
<fieldset>
<legend>{{ __('site.foryou.motif') }}</legend>
<div class="sizes motifs">
<label class="none"><input type="radio" name="motif_id" value="" @checked(! old('motif_id'))><span>{{ __('site.foryou.no_motif') }}</span></label>
@foreach ($motifs as $motif)<label><input type="radio" name="motif_id" value="{{ $motif->id }}" @checked(old('motif_id') == $motif->id)><span><img src="{{ Storage::disk('public')->url($motif->path) }}" alt="{{ $motif->t('name') }}"></span></label>@endforeach
</div>
</fieldset>
@endif
<div class="field">
<label for="image">{{ __('site.foryou.image') }}</label>
<input id="image" name="image" type="file" accept="image/jpeg,image/png,image/webp" aria-describedby="image-info" data-error="{{ __('site.foryou.errors.image') }}">
<p id="image-info">@error('image')<strong class="error">{{ $message }}</strong>@else{{ __('site.foryou.image_help') }}@enderror</p>
</div>
<div class="field"><label class="check"><input id="rights" type="checkbox" name="rights" value="1"><span>{{ __('site.foryou.rights') }}</span></label>@error('rights')<p><strong class="error">{{ $message }}</strong></p>@enderror</div>
@foreach (['width' => 20, 'x' => 0, 'y' => 0] as $r => $min)
<div class="field"><label for="{{ $r }}">{{ __("site.foryou.$r") }}</label><input id="{{ $r }}" name="{{ $r }}" type="range" min="{{ $min }}" max="100" value="{{ $start[$r] }}" dir="ltr"></div>
@endforeach

<h2>{{ __('site.details') }}</h2>
<div class="field qty"><label for="quantity">{{ __('site.quantity') }}</label><input id="quantity" name="quantity" type="number" min="1" max="500" value="{{ old('quantity', 1) }}" required>@error('quantity')<p><strong class="error">{{ $message }}</strong></p>@enderror</div>
<x-site.field name="customer_name" :label="__('site.name')" autocomplete="name" maxlength="255" required />
<x-site.field name="phone" :label="__('site.phone')" type="tel" autocomplete="tel" required :help="__('site.foryou.phone_help')" />
<x-site.field name="email" :label="__('site.email')" type="email" autocomplete="email" />
<x-site.field name="city" :label="__('site.city')" autocomplete="address-level2" maxlength="255" />
<x-site.field name="note" :label="__('site.note')"><textarea id="note" name="note" rows="3" maxlength="1000">{{ old('note') }}</textarea></x-site.field>
<p style="margin-bottom:24px">{{ __('site.foryou.before_send') }}</p>
<button class="btn">{{ __('site.foryou.send') }}</button>
</div>
</form>
<script src="{{ asset('js/for-you.js') }}?v={{ filemtime(public_path('js/for-you.js')) }}" defer></script>
</x-site.layout>
