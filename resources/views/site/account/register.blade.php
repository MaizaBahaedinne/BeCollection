<x-site.layout :title="__('account.register')" :index="false">
<section class="block page auth">
<h1>{{ __('account.register') }}</h1>
@if (session('status'))<p class="notice" role="status">{{ session('status') }}</p>@endif
@error('link')<p class="error" role="alert">{{ $message }}</p>@enderror
<p>{{ __('account.why') }}</p>
<form method="post" action="{{ route('account.register') }}">
@csrf
<x-site.field name="name" :label="__('site.name')" autocomplete="name" maxlength="255" required />
<x-site.field name="phone" :label="__('site.phone')" type="tel" autocomplete="tel" :help="__('account.phone_help')" />
<x-site.field name="email" :label="__('account.email')" type="email" autocomplete="email" :help="__('account.email_help')" />
<x-site.field name="password" :label="__('account.password')" type="password" autocomplete="new-password" minlength="8" maxlength="72" required :help="__('account.password_help')" />
<button class="btn">{{ __('account.register') }}</button>
</form>
@if (config('services.google.client_id'))
<p><a class="btn alt" href="{{ route('account.google') }}">{{ __('account.google') }}</a></p>
@endif
<p>{{ __('account.has_account') }} <a class="u" href="{{ route('account.login') }}">{{ __('account.login') }}</a></p>
</section>
</x-site.layout>
