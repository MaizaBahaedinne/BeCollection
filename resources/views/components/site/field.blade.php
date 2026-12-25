@props(['name', 'label', 'type' => 'text', 'help' => null, 'value' => null])
<div class="field">
<label for="{{ $name }}">{{ $label }}</label>
@if ($slot->isEmpty())
<input id="{{ $name }}" name="{{ $name }}" type="{{ $type }}" value="{{ $type === 'password' ? '' : old($name, $value) }}" {{ $attributes }} @if ($type === 'tel' || $type === 'email') dir="ltr" @endif @error($name) aria-invalid="true" @enderror aria-describedby="{{ $name }}-info">
@else
{{ $slot }}
@endif
<p id="{{ $name }}-info">@error($name)<strong class="error">{{ $message }}</strong>@else{{ $help }}@enderror</p>
</div>
