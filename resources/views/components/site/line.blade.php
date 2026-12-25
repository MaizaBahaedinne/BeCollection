@props(['variant'])
<b>{{ $variant->product->t('name') }}</b>
<span>{{ collect([$variant->color?->t('name'), $variant->size])->filter()->join(', ') ?: __('site.one_size') }}</span>
