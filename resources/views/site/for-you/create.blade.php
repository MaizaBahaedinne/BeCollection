@php
    use App\Http\Controllers\Site\ForYouController;
    $color = $colors->first()?->hex;
@endphp
<x-site.layout :title="__('site.foryou.title', ['name' => $mockup->t('name')])" :description="__('site.foryou.intro')" :index="$mockup->is_active">
<x-slot:head><link rel="stylesheet" href="{{ asset('css/for-you.css') }}?v={{ filemtime(public_path('css/for-you.css')) }}"></x-slot:head>
<x-site.mockups />
<form class="for-you page" method="post" action="{{ route('for-you.store', ['slug' => $mockup->slug]) }}" enctype="multipart/form-data" data-failed="{{ __('site.foryou.errors.failed') }}" data-empty="{{ __('site.foryou.errors.empty') }}" data-image="{{ __('site.foryou.errors.image') }}">
@csrf
<h1>{{ $mockup->t('name') }}</h1>
<noscript><p class="error">{{ __('site.foryou.noscript') }}</p></noscript>
<div class="preview">
@if (count($mockup->sides()) > 1)
<div class="sizes sides" role="group" aria-label="{{ __('site.foryou.side') }}">
@foreach ($mockup->sides() as $side)<label><input type="radio" name="view" value="{{ $side }}" @checked($loop->first)><span>{{ __("site.foryou.$side") }}</span></label>@endforeach
</div>
@endif
@foreach ($mockup->sides() as $side)
<x-site.stage :mockup="$mockup" :color="$color" :side="$side" class="editing" :hidden="! $loop->first" tabindex="0" role="application" :aria-label="__('site.foryou.canvas', ['side' => __('site.foryou.'.$side)])" />
@endforeach
<p>{{ __('site.foryou.preview_note') }}</p>
</div>

<div>
@if ($colors->isNotEmpty())
<fieldset>
<legend>{{ __('site.foryou.color') }}</legend>
<div class="sizes swatches">
@foreach ($colors as $c)<label title="{{ $c->t('name') }}"><input type="radio" name="color_id" value="{{ $c->id }}" data-hex="{{ $c->hex }}" @checked($loop->first)><span style="background:{{ $c->hex }}"><span class="sr">{{ $c->t('name') }}</span></span></label>@endforeach
</div>
</fieldset>
@endif

<fieldset class="add">
<legend>{{ __('site.foryou.add') }}</legend>
<div class="sizes">
<button type="button" class="opt" data-add="text">{{ __('site.foryou.text') }}</button>
<label class="opt file"><input type="file" id="picture" accept="image/jpeg,image/png,image/webp" aria-describedby="picture-info"><span>{{ __('site.foryou.image') }}</span></label>
</div>
<p class="small" id="picture-info">{{ __('site.foryou.image_help') }}</p>
<div class="sizes tiles">
@foreach (ForYouController::SHAPES as $shape)<button type="button" class="opt" data-add="shape" data-shape="{{ $shape }}" aria-label="{{ __("site.foryou.shapes.$shape") }}" title="{{ __("site.foryou.shapes.$shape") }}"></button>@endforeach
</div>
@if ($motifs->isNotEmpty())
<p class="small">{{ __('site.foryou.motifs') }}</p>
<div class="sizes tiles motifs">
@foreach ($motifs as $motif)<button type="button" class="opt" data-add="motif" data-motif="{{ $motif->id }}"><img src="{{ Storage::disk('public')->url($motif->path) }}" alt="{{ $motif->t('name') }}"></button>@endforeach
</div>
@endif
</fieldset>
<p class="error" id="design-error" role="alert" hidden></p>

<fieldset class="edit" hidden>
<legend>{{ __('site.foryou.selected') }}</legend>
<div class="field" data-for="text"><label for="l-text">{{ __('site.foryou.your_text') }}</label><input id="l-text" type="text" maxlength="40" dir="auto" autocomplete="off" data-default="{{ __('site.foryou.default_text') }}"></div>
<div class="sizes" data-for="text" role="group" aria-label="{{ __('site.foryou.font') }}">
@foreach (ForYouController::FONTS as $font)<label><input type="radio" name="l-font" value="{{ $font }}"><span class="f-{{ $font }}">{{ __("site.foryou.fonts.$font") }}</span></label>@endforeach
</div>
<div class="field" data-for="text shape"><label for="l-color">{{ __('site.foryou.color') }}</label><input id="l-color" type="color"></div>
<div class="field"><label for="l-size">{{ __('site.foryou.size') }}</label><input id="l-size" type="range" min="20" max="1500" dir="ltr"></div>
<div class="field"><label for="l-angle">{{ __('site.foryou.angle') }}</label><input id="l-angle" type="range" min="-180" max="180" dir="ltr"></div>
<div class="acts">
@foreach (['center', 'up', 'down', 'copy', 'delete'] as $act)<button type="button" class="link" data-act="{{ $act }}">{{ __("site.foryou.acts.$act") }}</button>@endforeach
</div>
</fieldset>

<h2>{{ __('site.foryou.your_request') }}</h2>
@if ($mockup->sizes)
<fieldset>
<legend>{{ __('site.foryou.garment_size') }}</legend>
<div class="sizes">@foreach ($mockup->sizes as $size)<label><input type="radio" name="size" value="{{ $size }}" required><span>{{ $size }}</span></label>@endforeach</div>
<p class="small" id="size-info"></p>
</fieldset>
@endif
<div class="field qty"><label for="quantity">{{ __('site.quantity') }}</label><input id="quantity" name="quantity" type="number" min="1" max="500" value="1" required><p id="quantity-info"></p></div>
<x-site.field name="customer_name" :value="$customer?->name" :label="__('site.name')" autocomplete="name" maxlength="255" required />
<x-site.field name="phone" :value="$customer?->phone" :label="__('site.phone')" type="tel" autocomplete="tel" required :help="__('site.foryou.phone_help')" />
<x-site.field name="email" :value="$customer?->email" :label="__('site.email')" :help="App\Services\ShopMailer::ready() ? __('mail.help') : null" type="email" autocomplete="email" />
<x-site.field name="city" :value="$customer?->city" :label="__('site.city')" autocomplete="address-level2" maxlength="255" />
<x-site.field name="note" :label="__('site.note')"><textarea id="note" name="note" rows="3" maxlength="1000"></textarea></x-site.field>
<div class="field rights" hidden><label class="check"><input id="rights" type="checkbox" name="rights" value="1"><span>{{ __('site.foryou.rights') }}</span></label><p id="rights-info"></p></div>
<p class="before">{{ __('site.foryou.before_send') }}</p>
<p class="error" id="form-error" role="alert" hidden></p>
<button class="btn">{{ __('site.foryou.send') }}</button>
</div>
</form>
<script src="{{ asset('js/for-you.js') }}?v={{ filemtime(public_path('js/for-you.js')) }}" defer></script>
</x-site.layout>
