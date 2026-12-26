<?php

namespace App\Services;

use App\Enums\Fulfilment;
use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\ProductVariant;
use App\Models\Setting;
use App\Models\StockLevel;
use App\Models\Store;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class OrderService
{
    public function __construct(private StockService $stock) {}

    /**
     * Crée la commande et retire aussitôt les pièces du stock.
     *
     * @param  array<string, mixed>  $customer  Coordonnées déjà validées
     * @param  array<int, int>  $lines  Identifiant de déclinaison => quantité
     */
    public function place(array $customer, Fulfilment $fulfilment, array $lines, ?Store $pickupStore = null): Order
    {
        if ($lines === [] || min($lines) < 1) {
            $this->fail(__('site.errors.cart'));
        }
        if ($fulfilment === Fulfilment::Pickup && ! ($pickupStore?->is_active && $pickupStore->pickup_enabled)) {
            $this->fail(__('site.errors.pickup'));
        }

        return DB::transaction(function () use ($customer, $fulfilment, $lines, $pickupStore) {
            $variants = ProductVariant::with(['product', 'color'])->findMany(array_keys($lines))->keyBy('id');
            foreach (array_keys($lines) as $id) {
                if (! $variants->get($id)?->is_active || ! $variants[$id]->product->is_published) {
                    $this->fail(__('site.errors.unavailable'));
                }
            }

            $stores = $fulfilment === Fulfilment::Pickup
                ? collect([$pickupStore])
                : Store::where(['is_active' => true, 'ships_online' => true])->orderBy('position')->orderBy('id')->get();
            $allocation = $this->allocate($stores, $lines, $variants);

            $subtotal = collect($lines)->map(fn (int $quantity, int $id) => $variants[$id]->finalPrice() * $quantity)->sum();
            $fee = $fulfilment === Fulfilment::Delivery ? (int) Setting::get('shipping_fee', '0') : 0;

            $order = Order::create([
                ...collect($customer)->only(['customer_name', 'phone', 'email', 'governorate', 'city', 'address', 'note'])->all(),
                'token' => str()->random(40),
                'status' => OrderStatus::New,
                'fulfilment' => $fulfilment,
                'pickup_store_id' => $fulfilment === Fulfilment::Pickup ? $pickupStore->id : null,
                'locale' => app()->getLocale(),
                'subtotal' => $subtotal,
                'shipping_fee' => $fee,
                'total' => $subtotal + $fee,
            ]);
            $order->update(['number' => sprintf('BC-%06d', $order->id)]);

            foreach ($lines as $id => $quantity) {
                $variant = $variants[$id];
                $order->items()->create([
                    'product_variant_id' => $id,
                    'store_id' => $allocation[$id]->id,
                    'product_name' => $variant->product->t('name', 'fr'),
                    'color' => $variant->color?->t('name', 'fr'),
                    'size' => $variant->size,
                    'sku' => $variant->sku,
                    'unit_price' => $variant->finalPrice(),
                    'quantity' => $quantity,
                ]);
                $this->stock->move($allocation[$id], $variant, -$quantity, 'commande', $order->number);
            }
            $order->events()->create(['status' => OrderStatus::New, 'user_id' => auth()->id()]);

            return $order;
        }, 3);
    }

    public function advance(Order $order, OrderStatus $to): void
    {
        DB::transaction(function () use ($order, $to) {
            $locked = Order::query()->lockForUpdate()->findOrFail($order->id);
            if (! in_array($to, $locked->status->next($locked->fulfilment), true)) {
                $this->fail('La commande a changé entre-temps. Rechargez la page.');
            }

            if ($to->restocks()) {
                foreach ($locked->items()->with(['store', 'variant'])->orderBy('product_variant_id')->get() as $item) {
                    $this->stock->move($item->store, $item->variant, $item->quantity, $to === OrderStatus::Returned ? 'retour' : 'annulation', $locked->number);
                }
            }
            $locked->update(['status' => $to]);
            $locked->events()->create(['status' => $to, 'user_id' => auth()->id()]);
        }, 3);

        $order->refresh();
        app(ShopMailer::class)->order($order);
    }

    /**
     * Un seul magasin pour toute la commande si possible, sinon un magasin par article.
     *
     * @return array<int, Store>
     */
    private function allocate(Collection $stores, array $lines, Collection $variants): array
    {
        $levels = StockLevel::whereIn('store_id', $stores->pluck('id'))->whereIn('product_variant_id', array_keys($lines))
            ->orderBy('id')->lockForUpdate()->get()
            ->groupBy('store_id')->map(fn ($group) => $group->pluck('quantity', 'product_variant_id'));
        $has = fn (Store $store, int $id) => ($levels->get($store->id)?->get($id) ?? 0) >= $lines[$id];

        $single = $stores->first(fn (Store $store) => collect($lines)->keys()->every(fn (int $id) => $has($store, $id)));
        if ($single) {
            return array_fill_keys(array_keys($lines), $single);
        }

        $result = [];
        foreach (array_keys($lines) as $id) {
            $result[$id] = $stores->first(fn (Store $store) => $has($store, $id))
                ?? $this->fail(__('site.errors.stock', ['name' => $variants[$id]->product->t('name')]));
        }

        return $result;
    }

    private function fail(string $message): never
    {
        throw ValidationException::withMessages(['order' => $message]);
    }
}
