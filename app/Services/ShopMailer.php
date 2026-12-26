<?php

namespace App\Services;

use App\Enums\CustomStatus;
use App\Enums\Fulfilment;
use App\Enums\OrderStatus;
use App\Mail\ShopMail;
use App\Models\CustomRequest;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\User;
use App\Support\Money;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Traits\Localizable;

/**
 * E-mails de commande et de For You.
 * Ils partent après la réponse : une panne est notée dans le journal, sans bloquer personne.
 */
class ShopMailer
{
    use Localizable;

    /** Le serveur a-t-il une vraie messagerie ? */
    public static function ready(): bool
    {
        return config('mail.default') !== 'log' && ! str_ends_with((string) config('mail.from.address'), '@example.com');
    }

    /** Prévient le client, dans sa langue, des étapes qui le concernent. */
    public function order(Order $order): void
    {
        $tells = match ($order->status) {
            OrderStatus::New, OrderStatus::Confirmed, OrderStatus::Shipped, OrderStatus::Cancelled => true,
            OrderStatus::Ready => $order->fulfilment === Fulfilment::Pickup,
            default => false,
        };
        if (! $tells) {
            return;
        }

        $this->customer($order->email, $order->locale, $order->status === OrderStatus::New, function () use ($order) {
            $order->loadMissing(['items.variant.product', 'items.variant.color', 'pickupStore']);
            $store = $order->pickupStore;

            return new ShopMail(
                __("mail.order.{$order->status->value}.0", ['number' => $order->number]),
                __("mail.order.{$order->status->value}.1"),
                array_filter([
                    __('site.order_number') => $order->number,
                    __('site.pickup_at') => $store ? collect([$store->name, $store->address, $store->city])->filter()->join(', ') : null,
                    __('promo.discount', ['code' => $order->promo_code]) => $order->discount ? Money::minus($order->discount) : null,
                    __('site.shipping') => $order->fulfilment === Fulfilment::Delivery ? ($order->shipping_fee ? Money::format($order->shipping_fee) : __('site.free')) : null,
                    __($order->status === OrderStatus::Cancelled ? 'site.total' : 'site.to_pay') => Money::format($order->total),
                ]),
                $order->items->map(fn (OrderItem $item) => [
                    $item->variant->product->t('name'),
                    $this->detail([$item->variant->color?->t('name'), $item->size], $item->quantity),
                    Money::format($item->unit_price * $item->quantity),
                ])->all(),
                __('mail.see_order'),
                $this->link('order', ['locale' => $order->locale, 'token' => $order->token]),
            );
        });
    }

    public function custom(CustomRequest $custom): void
    {
        if (! in_array($custom->status, [CustomStatus::New, CustomStatus::Quoted, CustomStatus::Making, CustomStatus::Ready, CustomStatus::Cancelled], true)) {
            return;
        }

        $this->customer($custom->email, $custom->locale, $custom->status === CustomStatus::New, fn () => new ShopMail(
            __("mail.custom.{$custom->status->value}", ['number' => $custom->number]),
            __("site.foryou.statuses.{$custom->status->value}").($custom->status === CustomStatus::Quoted && $custom->reply ? "\n\n{$custom->reply}" : ''),
            array_filter([
                __('site.foryou.price') => $custom->price !== null ? Money::format($custom->price) : null,
                __('site.foryou.deposit') => $custom->deposit && ! $custom->deposit_paid_at ? Money::format($custom->deposit) : null,
            ]),
            [[$custom->product_name, $this->detail([$custom->color, $custom->size], $custom->quantity), '']],
            __($custom->status === CustomStatus::Quoted ? 'mail.answer' : 'mail.see_request'),
            $this->link('for-you.request', ['locale' => $custom->locale, 'token' => $custom->token]),
        ));
    }

    /** @param Collection<int, User> $users */
    public function teamOrder(Collection $users, Order $order, string $url): void
    {
        $this->team($users, fn () => new ShopMail(
            "Nouvelle commande {$order->number}",
            'Appelez le client pour confirmer la commande.',
            array_filter([
                'Client' => $order->customer_name,
                'Téléphone' => $order->phone,
                'Réception' => $order->fulfilment === Fulfilment::Pickup ? "Retrait : {$order->pickupStore?->name}" : 'Livraison : '.collect([$order->address, $order->city, $order->governorate])->filter()->join(', '),
                'Note' => $order->note,
                'Code promo' => $order->promo_code ? $order->promo_code.($order->discount ? ' (-'.Money::format($order->discount).')' : ' (livraison gratuite)') : null,
                'Total' => Money::format($order->total),
            ]),
            $order->items()->with('store')->get()->map(fn (OrderItem $item) => [
                $item->product_name,
                $this->detail([$item->color, $item->size], $item->quantity).", stock : {$item->store?->name}",
                Money::format($item->unit_price * $item->quantity),
            ])->all(),
            'Ouvrir la commande',
            $url,
        ));
    }

    /** @param Collection<int, User> $users */
    public function teamCustom(Collection $users, CustomRequest $custom, string $title, string $url): void
    {
        $this->team($users, fn () => new ShopMail(
            $title,
            'Demande For You',
            array_filter(['Client' => $custom->customer_name, 'Téléphone' => $custom->phone, 'Note' => $custom->note]),
            [[$custom->product_name, $this->detail([$custom->color, $custom->size], $custom->quantity), '']],
            'Ouvrir la demande',
            $url,
        ));
    }

    private function customer(?string $email, ?string $locale, bool $first, callable $build): void
    {
        if (! $email) {
            return;
        }
        // Le premier e-mail part vers une adresse tapée par n'importe qui : on limite l'abus.
        if ($first && ! RateLimiter::attempt('shop-mail:'.sha1(mb_strtolower($email)), 5, fn () => true, 3600)) {
            return;
        }
        $locale = $locale ?: 'fr';
        $this->send(collect([$email]), fn () => $this->withLocale($locale, $build)->locale($locale));
    }

    private function team(Collection $users, callable $build): void
    {
        $this->send($users->pluck('email')->filter()->unique(), fn () => $this->withLocale('fr', $build)->locale('fr'));
    }

    /** @param Collection<int, string> $emails Un envoi par personne : les adresses ne sont pas partagées. */
    private function send(Collection $emails, callable $build): void
    {
        if (! self::ready() || $emails->isEmpty()) {
            return;
        }
        rescue(function () use ($emails, $build) {
            $mails = $emails->mapWithKeys(fn (string $email) => [$email => $build()]);
            defer(fn () => $mails->each(fn (ShopMail $mail, string $email) => rescue(fn () => Mail::to($email)->send($mail))));
        });
    }

    private function detail(array $parts, int $quantity): string
    {
        return collect($parts)->filter()->push(__('site.quantity').' : '.$quantity)->join(', ');
    }

    /** L'adresse vient du .env, jamais de la requête. */
    private function link(string $route, array $parameters): string
    {
        return rtrim(config('app.url'), '/').route($route, $parameters, false);
    }
}
