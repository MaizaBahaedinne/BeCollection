<?php

namespace App\Http\Controllers\Site;

use App\Enums\Fulfilment;
use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\Setting;
use App\Models\Store;
use App\Services\Cart;
use App\Services\OrderService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class CheckoutController extends Controller
{
    public const GOVERNORATES = ['Ariana', 'Béja', 'Ben Arous', 'Bizerte', 'Gabès', 'Gafsa', 'Jendouba', 'Kairouan', 'Kasserine', 'Kébili', 'Le Kef', 'Mahdia', 'La Manouba', 'Médenine', 'Monastir', 'Nabeul', 'Sfax', 'Sidi Bouzid', 'Siliana', 'Sousse', 'Tataouine', 'Tozeur', 'Tunis', 'Zaghouan'];

    public function __construct(private Cart $cart) {}

    public function show(): View|RedirectResponse
    {
        $items = $this->cart->items();
        if ($items->isEmpty()) {
            return redirect()->route('cart');
        }

        return view('site.checkout', [
            'items' => $items,
            'subtotal' => $items->sum('total'),
            'fee' => (int) Setting::get('shipping_fee', '0'),
            'stores' => $this->cart->pickupStores(),
            'governorates' => self::GOVERNORATES,
        ]);
    }

    public function store(Request $request, OrderService $orders): RedirectResponse
    {
        // Accepte 20 123 456, +216 20123456 ou 0021620123456, enregistre 8 chiffres.
        $phone = preg_replace('/^(00216|216)(?=\d{8}$)/', '', preg_replace('/\D/', '', (string) $request->input('phone')));
        $request->merge(['phone' => $phone]);

        $data = $request->validate([
            'fulfilment' => ['required', Rule::enum(Fulfilment::class)],
            'pickup_store_id' => 'nullable|required_if:fulfilment,pickup|integer|exists:stores,id',
            'customer_name' => 'required|string|max:255',
            'phone' => ['required', 'regex:/^[2-9]\d{7}$/'],
            'email' => 'nullable|email|max:255',
            'governorate' => ['nullable', 'required_if:fulfilment,delivery', Rule::in(self::GOVERNORATES)],
            'city' => 'nullable|required_if:fulfilment,delivery|string|max:255',
            'address' => 'nullable|required_if:fulfilment,delivery|string|max:255',
            'note' => 'nullable|string|max:1000',
        ], [
            'required' => __('site.errors.required'),
            'required_if' => __('site.errors.required'),
            'phone.regex' => __('site.errors.phone'),
            '*' => __('site.errors.invalid'),
        ]);

        $mode = Fulfilment::from($data['fulfilment']);
        if ($mode === Fulfilment::Pickup) {
            unset($data['governorate'], $data['city'], $data['address']);
        }
        $order = $orders->place($data, $mode, $this->cart->lines(), $mode === Fulfilment::Pickup ? Store::find($data['pickup_store_id']) : null);
        $this->cart->clear();

        return redirect()->route('order', ['token' => $order->token]);
    }

    public function order(string $token): View
    {
        return view('site.order', [
            'order' => Order::with(['items.variant.product.images', 'items.variant.product.category', 'items.variant.color', 'pickupStore'])->where('token', $token)->firstOrFail(),
        ]);
    }
}
