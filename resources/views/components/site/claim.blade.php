{{-- Rattacher une commande à son compte. --}}
@props(['type', 'record'])
@php($customer = auth('customer')->user())
@if ($record->customer_id === null)
<div class="claim">
@if ($customer)
<form method="post" action="{{ route('account.claim', ['type' => $type, 'token' => $record->token]) }}">@csrf<button class="link">{{ __('account.claim') }}</button></form>
@else
<p>{{ __('account.claim_guest') }}</p>
<p><a class="u" href="{{ route('account.register') }}">{{ __('account.register') }}</a> &nbsp; <a class="u" href="{{ route('account.login') }}">{{ __('account.login') }}</a></p>
@endif
</div>
@elseif ($customer?->id === $record->customer_id)
<p class="claim"><a class="u" href="{{ route('account') }}">{{ __('account.title') }}</a></p>
@endif
