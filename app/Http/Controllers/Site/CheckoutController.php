<?php

namespace App\Http\Controllers\Site;

use App\Enums\Fulfilment;
use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\Store;
use App\Services\Cart;
use App\Services\CustomerAuth;
use App\Services\OrderService;
use App\Services\ShopMailer;
use App\Services\TeamNotifier;
use App\Support\Phone;
use App\Support\Track;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class CheckoutController extends Controller
{
    public const GOVERNORATES = ['Ariana', 'Béja', 'Ben Arous', 'Bizerte', 'Gabès', 'Gafsa', 'Jendouba', 'Kairouan', 'Kasserine', 'Kébili', 'Le Kef', 'Mahdia', 'La Manouba', 'Médenine', 'Monastir', 'Nabeul', 'Sfax', 'Sidi Bouzid', 'Siliana', 'Sousse', 'Tataouine', 'Tozeur', 'Tunis', 'Zaghouan'];

    public function __construct(private Cart $cart, private CustomerAuth $auth) {}

    public function show(): View|RedirectResponse
    {
        $items = $this->cart->items();
        if ($items->isEmpty()) {
            return redirect()->route('cart');
        }

        return view('site.checkout', [
            'items' => $items,
            'totals' => $this->cart->totals($items),
            'stores' => $this->cart->pickupStores(),
            'governorates' => self::GOVERNORATES,
            'customer' => $this->auth->user(),
        ]);
    }

    public function store(Request $request, OrderService $orders, TeamNotifier $team, ShopMailer $mailer): RedirectResponse
    {
        $request->merge(['phone' => Phone::normalize($request->input('phone'))]);

        $data = $request->validate([
            'fulfilment' => ['required', Rule::enum(Fulfilment::class)],
            'pickup_store_id' => 'nullable|required_if:fulfilment,pickup|integer|exists:stores,id',
            'customer_name' => 'required|string|max:255',
            'phone' => ['required', Phone::RULE],
            'email' => 'nullable|email|max:255',
            'governorate' => ['nullable', 'required_if:fulfilment,delivery', Rule::in(self::GOVERNORATES)],
            'city' => 'nullable|required_if:fulfilment,delivery|string|max:255',
            'address' => 'nullable|required_if:fulfilment,delivery|string|max:255',
            'note' => 'nullable|string|max:1000',
            'shown' => 'nullable|array',
            'shown.*' => 'nullable|integer',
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
        try {
            $order = $orders->place(
                $data, $mode, $this->cart->lines(), $mode === Fulfilment::Pickup ? Store::find($data['pickup_store_id']) : null,
                $this->cart->code(), isset($data['shown'][$mode->value]) ? (int) $data['shown'][$mode->value] : null,
            );
        } catch (ValidationException $e) {
            // Code refusé : il est retiré, et le client voit le vrai total avant de valider à nouveau.
            if (isset($e->errors()['code'])) {
                $this->cart->setCode(null);
            }
            throw $e;
        }
        if ($customer = $this->auth->user()) {
            $order->update(['customer_id' => $customer->id]);
            // Première adresse connue : elle remplira la prochaine commande.
            if ($mode === Fulfilment::Delivery && ! $customer->address) {
                $customer->update(Arr::only($data, ['governorate', 'city', 'address']));
            }
        }
        $this->cart->clear();
        $team->order($order);
        $mailer->order($order);

        return redirect()->route('order', ['token' => $order->token])->with('track', [Track::purchase($order)]);
    }

    public function order(string $token): View
    {
        $order = Order::with(['items.variant.product.images', 'items.variant.product.category', 'items.variant.color', 'pickupStore'])->where('token', $token)->firstOrFail();
        $this->auth->remember($order);

        return view('site.order', ['order' => $order]);
    }
}
