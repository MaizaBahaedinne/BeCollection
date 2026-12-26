<?php

namespace App\Services;

use App\Models\Setting;
use Illuminate\Support\Collection;

/** Réglages de l'admin utiles au site public. */
class Site
{
    /** Informations sans lesquelles les pages légales ne sont pas publiées. */
    public const LEGAL_FIELDS = ['company_name', 'tax_id', 'company_address', 'contact_phone', 'contact_email', 'delivery_min', 'delivery_max'];

    private Collection $settings;

    public function __construct()
    {
        $this->settings = Setting::query()->pluck('value', 'key');
    }

    public function get(string $key): ?string
    {
        return $this->settings->get($key) ?: null;
    }

    public function shippingFee(): int
    {
        return (int) $this->get('shipping_fee');
    }

    public function deliveryDelay(): string
    {
        [$min, $max] = [$this->get('delivery_min'), $this->get('delivery_max')];

        return $min === $max ? __('pages.delay_one', ['days' => $max]) : __('pages.delay_range', ['min' => $min, 'max' => $max]);
    }

    public function legalPublished(): bool
    {
        return $this->get('legal_published') === '1' && collect(self::LEGAL_FIELDS)->every(fn (string $key) => $this->get($key) !== null);
    }
}
