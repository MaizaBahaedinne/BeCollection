@props(['shape', 'color' => null, 'side' => 'front', 'design' => [], 'visual' => null, 'editing' => false])
@php($d = [...['text' => '', 'font' => 'bloc', 'color' => '#ffffff', 'x' => 50, 'y' => 50, 'width' => 80], ...$design])
<div class="stage" dir="ltr" style="color:{{ $color ?? '#000000' }}" data-shape="{{ $shape->value }}" role="img" aria-label="{{ __('site.foryou.preview') }}">
<svg aria-hidden="true"><use href="#{{ $shape->value.($side === 'back' ? '-back' : '') }}"/></svg>
<div class="zone z-{{ $shape->value }}">
<div class="art" data-width="{{ $d['width'] }}" style="left:{{ $d['x'] }}%;top:{{ $d['y'] }}%;width:{{ $d['width'] }}%">
<img alt="" @if ($visual) src="{{ $visual }}" @else hidden @endif>
<span dir="auto" class="f-{{ $d['font'] }}" style="color:{{ $d['color'] }}">{{ $d['text'] }}</span>
</div>
</div>
</div>
