<x-site.layout :title="__('account.new_password')" :index="false">
<section class="block page auth">
<h1>{{ __('account.new_password') }}</h1>
@if (session('status'))<p class="notice" role="status">{{ session('status') }}</p>@endif
@error('link')<p class="error" role="alert">{{ $message }}</p>@enderror
<form method="post" action="{{ $action }}">
@csrf
<x-site.field name="password" :label="__('account.new_password')" type="password" autocomplete="new-password" minlength="8" maxlength="72" required :help="__('account.password_help')" />
<button class="btn">{{ __('account.save') }}</button>
</form>
</section>
</x-site.layout>
