<?php

namespace App\Support;

use App\Models\Order;
use App\Models\Product;

/** Données de mesure : articles et montants, jamais de nom, de téléphone ni d'adresse. */
class Track
{
    /** @return array{0: string, 1: array<string, mixed>} */
    public static function product(string $event, Product $product, int $price, int $quantity = 1): array
    {
        return self::event($event, $price * $quantity, [self::item($product->id, $product->t('name', 'fr'), $price, $quantity)]);
    }

    public static function purchase(Order $order): array
    {
        $order->loadMissing('items.variant');
        [$name, $data] = self::event('purchase', $order->subtotal - $order->discount, $order->items
            ->map(fn ($item) => self::item($item->variant->product_id, $item->product_name, $item->unit_price, $item->quantity))->all());

        return [$name, [...$data, 'transaction_id' => $order->number, 'shipping' => $order->shipping_fee / 1000, ...($order->promo_code ? ['coupon' => $order->promo_code] : [])]];
    }

    /** @param array<int, array<string, mixed>> $items */
    public static function event(string $event, int $value, array $items): array
    {
        return [$event, ['currency' => 'TND', 'value' => $value / 1000, 'items' => $items]];
    }

    public static function item(int $id, string $name, int $price, int $quantity): array
    {
        return ['item_id' => (string) $id, 'item_name' => $name, 'price' => $price / 1000, 'quantity' => $quantity];
    }
}
