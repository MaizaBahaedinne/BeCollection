{!! $title !!}

{!! $text !!}

@foreach ($lines as [$name, $detail, $price])
- {!! $name !!}, {!! $detail !!}{!! $price ? " : $price" : '' !!}
@endforeach

@foreach ($facts as $label => $value)
{!! $label !!} : {!! $value !!}
@endforeach

{!! $button !!} : {!! $url !!}

@if ($contact)
{!! __('mail.question') !!} {!! implode(', ', $contact) !!}
@endif
