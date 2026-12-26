@php($rtl = app()->getLocale() === 'ar')
@php($start = $rtl ? 'right' : 'left')
@php($end = $rtl ? 'left' : 'right')
<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" dir="{{ $rtl ? 'rtl' : 'ltr' }}">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<meta name="color-scheme" content="light">
<title>{{ $title }}</title>
</head>
<body style="margin:0;background:#fff;color:#000;font-family:Verdana,Tahoma,sans-serif;font-size:15px;line-height:1.6">
<table role="presentation" width="100%" cellpadding="0" cellspacing="0"><tr><td style="padding:24px 16px">
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" dir="{{ $rtl ? 'rtl' : 'ltr' }}" style="max-width:560px;text-align:{{ $start }}">
<tr><td style="padding-bottom:16px;border-bottom:3px solid #000"><img src="{{ rtrim(config('app.url'), '/') }}/img/logo-noir.png" width="65" height="60" alt="Be Collection" style="display:block"></td></tr>
<tr><td style="padding:32px 0 24px">
<h1 style="margin:0 0 16px;font-size:24px;line-height:1.25">{{ $title }}</h1>
<p style="margin:0">{!! nl2br(e($text)) !!}</p>
</td></tr>
@if ($lines)
<tr><td><table role="presentation" width="100%" cellpadding="0" cellspacing="0">
@foreach ($lines as [$name, $detail, $price])
<tr><td style="padding:12px 0;border-top:1px solid #000;text-align:{{ $start }}"><b>{{ $name }}</b><br>{{ $detail }}</td><td style="padding:12px 0;border-top:1px solid #000;text-align:{{ $end }};vertical-align:top;white-space:nowrap"><bdi>{{ $price }}</bdi></td></tr>
@endforeach
</table></td></tr>
@endif
@if ($facts)
<tr><td><table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="border-top:3px solid #000">
@foreach ($facts as $label => $value)
<tr><td style="padding:8px 0;text-align:{{ $start }};vertical-align:top">{{ $label }}</td><td style="padding:8px 0 8px;text-align:{{ $end }}"><b><bdi>{{ $value }}</bdi></b></td></tr>
@endforeach
</table></td></tr>
@endif
<tr><td style="padding:24px 0 32px"><a href="{{ $url }}" style="display:inline-block;background:#000;color:#fff;text-decoration:none;font-weight:bold;padding:14px 24px">{{ $button }}</a></td></tr>
@if ($contact)<tr><td style="padding-top:16px;border-top:1px solid #000;font-size:13px">{{ __('mail.question') }} @foreach ($contact as $way)<bdi dir="ltr">{{ $way }}</bdi>@if (! $loop->last), @endif @endforeach</td></tr>@endif
</table>
</td></tr></table>
</body>
</html>
