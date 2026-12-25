@props(['product', 'image' => null, 'lazy' => true])
@php
    $image ??= $product->images->first();
    $drawing = ['hoodies' => 'hoodie', 'cargos' => 'cargo', 'casquettes' => 'cap', 'sneakers' => 'shoe'][$product->category->slug] ?? null;
@endphp
<span {{ $attributes->class(['pic', 'photo' => $image]) }}>
@if ($image)
<img src="{{ Storage::disk('public')->url($image->path) }}" alt="{{ $image->t('alt') ?: $product->t('name') }}" @if ($lazy) loading="lazy" @endif>
@elseif ($drawing)
<svg aria-hidden="true"><use href="#{{ $drawing }}"/></svg>
@else
<i class="logo mask"></i>
@endif
</span>
