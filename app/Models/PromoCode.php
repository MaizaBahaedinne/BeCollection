<?php

namespace App\Models;

use App\Enums\OrderStatus;
use App\Enums\PromoCodeType;
use App\Models\Concerns\HasPeriod;
use App\Support\Money;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PromoCode extends Model
{
    use HasPeriod;

    protected $guarded = [];

    protected $casts = [
        'type' => PromoCodeType::class, 'percent' => 'integer', 'amount' => 'integer', 'min_subtotal' => 'integer', 'max_uses' => 'integer',
        'starts_at' => 'datetime', 'ends_at' => 'datetime', 'once_per_phone' => 'boolean', 'with_promotions' => 'boolean', 'is_active' => 'boolean',
    ];

    public static function clean(?string $code): string
    {
        return mb_strtoupper(preg_replace('/\s+/u', '', (string) $code));
    }

    protected function code(): Attribute
    {
        return Attribute::set(fn (?string $value) => self::clean($value));
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    /** Une commande annulée rend le code. */
    public function uses(): HasMany
    {
        return $this->orders()->where('status', '!=', OrderStatus::Cancelled);
    }

    /**
     * Raison pour laquelle le code ne s'applique pas, ou null.
     *
     * @param  int  $eligible  Total des articles concernés par la remise
     */
    public function problem(int $subtotal, int $eligible, ?string $phone = null): ?string
    {
        return match (true) {
            ! $this->isRunning() => __('promo.errors.unknown'),
            $this->max_uses !== null && $this->uses()->count() >= $this->max_uses => __('promo.errors.used_up'),
            $subtotal < (int) $this->min_subtotal => __('promo.errors.minimum', ['amount' => Money::format($this->min_subtotal)]),
            $this->type !== PromoCodeType::Shipping && $eligible === 0 => __('promo.errors.promotions'),
            $phone !== null && $this->once_per_phone && $this->uses()->where('phone', $phone)->exists() => __('promo.errors.phone'),
            default => null,
        };
    }

    public function discount(int $eligible): int
    {
        return match ($this->type) {
            // Arrondi aux 100 millimes, en faveur du client : le total se paie en espèces.
            PromoCodeType::Percent => min($eligible, (int) ceil($eligible * $this->percent / 10000) * 100),
            PromoCodeType::Amount => min($eligible, (int) $this->amount),
            PromoCodeType::Shipping => 0,
        };
    }
}
