<x-site.layout :title="__('account.login')" :index="false">
<section class="block page auth">
<h1>{{ __('account.login') }}</h1>
@if (session('status'))<p class="notice" role="status">{{ session('status') }}</p>@endif
@error('link')<p class="error" role="alert">{{ $message }}</p>@enderror
<form method="post" action="{{ route('account.login') }}">
@csrf
<x-site.field name="login" :label="__('account.login_field')" autocomplete="username" autocapitalize="none" required />
<x-site.field name="password" :label="__('account.password')" type="password" autocomplete="current-password" required />
<div class="field"><label class="check"><input type="checkbox" name="remember" value="1" checked><span>{{ __('account.remember') }}</span></label></div>
<button class="btn">{{ __('account.login') }}</button>
</form>
@if (config('services.google.client_id'))
<p><a class="btn alt" href="{{ route('account.google') }}">{{ __('account.google') }}</a></p>
@endif
<p><a class="u" href="{{ route('account.forgot') }}">{{ __('account.forgot') }}</a></p>
<p>{{ __('account.no_account') }} <a class="u" href="{{ route('account.register') }}">{{ __('account.register') }}</a></p>
</section>
</x-site.layout>
