{{-- Une maquette et la zone du dessin. Les éléments sont dessinés par for-you.js. --}}
@props(['mockup', 'color' => null, 'side' => 'front', 'layers' => []])
@php
    [$left, $top, $width, $height] = $mockup->zoneFor($side);
    $photo = $side === 'back' ? $mockup->back_path : $mockup->front_path;
    $box = '0 0 1000 '.round(1000 * $height * 440 / ($width * 400));
@endphp
<div {{ $attributes->class('stage') }} dir="ltr" style="color:{{ $color ?? '#000000' }}" data-side="{{ $side }}" data-layers="{{ json_encode($layers) }}">
@if ($mockup->shape)
<svg viewBox="0 0 400 440" aria-hidden="true"><use href="#m-{{ $mockup->shape->value.($side === 'back' ? '-back' : '') }}"/></svg>
@else
<img src="{{ Storage::disk('public')->url($photo) }}" alt="">
@endif
@foreach (['art', 'handles'] as $part)
<svg class="zone {{ $part }}" viewBox="{{ $box }}" style="left:{{ $left }}%;top:{{ $top }}%;width:{{ $width }}%;height:{{ $height }}%" aria-hidden="true"></svg>
@endforeach
</div>
