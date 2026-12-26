<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Services\Cart;
use App\Support\Track;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CartController extends Controller
{
    public function __construct(private Cart $cart) {}

    public function show(): View
    {
        $items = $this->cart->items();

        return view('site.cart', ['items' => $items, 'subtotal' => $items->sum('total')]);
    }

    public function add(Request $request): RedirectResponse
    {
        $data = $request->validate(
            ['variant_id' => 'required|integer', 'quantity' => 'required|integer|min:1|max:20'],
            ['variant_id.*' => __('site.choose_error'), 'quantity.*' => __('site.errors.invalid')],
        );
        $variant = Cart::sellable()->find($data['variant_id']);
        $available = $variant ? Cart::available($variant) : 0;
        if ($available === 0) {
            return back()->withErrors(['variant_id' => __('site.choose_error')])->withInput();
        }

        $wanted = ($this->cart->lines()[$variant->id] ?? 0) + (int) $data['quantity'];
        if ($wanted > $available) {
            return back()->withErrors(['quantity' => __('site.max_stock', ['count' => $available])])->withInput();
        }
        $this->cart->set($variant->id, $wanted);

        return redirect()->route('cart')->with([
            'message' => __('site.added'),
            'track' => [Track::product('add_to_cart', $variant->product, $variant->finalPrice(), (int) $data['quantity'])],
        ]);
    }

    public function update(Request $request, string $variant): RedirectResponse
    {
        $data = $request->validate(['quantity' => 'required|integer|min:0|max:20'], ['quantity.*' => __('site.errors.invalid')]);
        $model = Cart::sellable()->find($variant);
        $quantity = (int) $data['quantity'];
        if (! $model || ! array_key_exists($model->id, $this->cart->lines())) {
            return redirect()->route('cart');
        }
        if ($quantity > ($available = Cart::available($model))) {
            return back()->withErrors(['quantity' => $model->product->t('name').' : '.__('site.max_stock', ['count' => $available])]);
        }
        $this->cart->set($model->id, $quantity);

        return redirect()->route('cart');
    }
}
