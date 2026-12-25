@php($money = fn ($x) => App\Support\Money::format($x))
<x-site.layout :title="__('account.title')" :index="false">
<section class="block page account">
<h1>{{ __('account.title') }}</h1>
@if (session('status'))<p class="notice" role="status">{{ session('status') }}</p>@endif
@error('link')<p class="error" role="alert">{{ $message }}</p>@enderror
<div class="who"><p><b>{{ $customer->name }}</b></p>
<form method="post" action="{{ route('account.logout') }}">@csrf<button class="link">{{ __('account.logout') }}</button></form></div>
@if ($customer->email && ! $customer->email_verified_at)
<div class="notice"><p>{{ __('account.unverified', ['email' => $customer->email]) }}</p><form method="post" action="{{ route('account.resend') }}">@csrf<button class="link">{{ __('account.resend') }}</button></form></div>
@endif

<h2>{{ __('account.orders') }}</h2>
@forelse ($orders as $order)
<a class="row" href="{{ route('order', ['token' => $order->token]) }}"><b><bdi>{{ $order->number }}</bdi></b><span>{{ $order->created_at->format('d/m/Y') }}</span><span>{{ __('site.statuses.'.$order->status->value) }}</span><bdi>{{ $money($order->total) }}</bdi></a>
@empty
<p>{{ __('account.no_orders') }}</p>
@endforelse

<h2>{{ __('account.customs') }}</h2>
@forelse ($customs as $custom)
<a class="row" href="{{ route('for-you.request', ['token' => $custom->token]) }}"><b><bdi>{{ $custom->number }}</bdi></b><span>{{ $custom->product_name }}</span><span>{{ __('site.foryou.statuses.'.$custom->status->value) }}</span><bdi>{{ $custom->price === null ? '' : $money($custom->price) }}</bdi></a>
@empty
<p>{{ __('account.no_customs') }}</p>
@endforelse

<div class="two">
<form method="post" action="{{ route('account.update') }}">
@csrf
<h2>{{ __('account.details') }}</h2>
<x-site.field name="name" :value="$customer->name" :label="__('site.name')" autocomplete="name" maxlength="255" required />
<x-site.field name="governorate" :label="__('site.governorate')"><select id="governorate" name="governorate"><option value="">{{ __('site.choose_one') }}</option>@foreach ($governorates as $g)<option @selected(old('governorate', $customer->governorate) === $g)>{{ $g }}</option>@endforeach</select></x-site.field>
<x-site.field name="city" :value="$customer->city" :label="__('site.city')" autocomplete="address-level2" maxlength="255" />
<x-site.field name="address" :value="$customer->address" :label="__('site.address')" autocomplete="street-address" maxlength="255" />
<button class="btn">{{ __('account.save') }}</button>
</form>
<form method="post" action="{{ route('account.access') }}">
@csrf
<h2>{{ __('account.access') }}</h2>
<x-site.field name="phone" :value="$customer->phone" :label="__('site.phone')" type="tel" autocomplete="tel" />
<x-site.field name="email" :value="$customer->email" :label="__('account.email')" type="email" autocomplete="email" />
<x-site.field name="new_password" :label="__('account.new_password')" type="password" autocomplete="new-password" minlength="8" maxlength="72" :help="$customer->password ? __('account.keep_password') : __('account.password_help')" />
@if ($customer->password)<x-site.field name="current_password" :label="__('account.current_password')" type="password" autocomplete="current-password" required :help="__('account.current_help')" />@endif
<button class="btn">{{ __('account.save') }}</button>
</form>
</div>
</section>
</x-site.layout>
