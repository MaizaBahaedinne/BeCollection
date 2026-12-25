<x-site.layout :title="__('account.forgot')" :index="false">
<section class="block page auth">
<h1>{{ __('account.forgot') }}</h1>
@if (session('status'))<p class="notice" role="status">{{ session('status') }}</p>@endif
@error('link')<p class="error" role="alert">{{ $message }}</p>@enderror
<form method="post" action="{{ route('account.forgot') }}">
@csrf
<x-site.field name="email" :label="__('account.email')" type="email" autocomplete="email" required />
<button class="btn">{{ __('account.send_link') }}</button>
</form>
<p>{{ __('account.forgot_phone') }} <a class="u" href="{{ route('stores') }}">{{ __('site.stores') }}</a></p>
</section>
</x-site.layout>
