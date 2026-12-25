<?php

namespace App\Services;

use App\Models\Customer;
use App\Models\CustomRequest;
use App\Models\Order;
use Illuminate\Support\Facades\Auth;

class CustomerAuth
{
    public function user(): ?Customer
    {
        return Auth::guard('customer')->user();
    }

    public function login(Customer $customer, bool $remember = false): void
    {
        Auth::guard('customer')->login($customer, $remember);
        session()->regenerate();
        session(['customer_key' => $customer->session_key]);

        // Commandes ouvertes dans ce navigateur : leur lien secret prouve qu'elles sont au client.
        foreach (session()->pull('claims', []) as [$type, $token]) {
            $this->claim($type, $token);
        }
    }

    public function logout(): void
    {
        Auth::guard('customer')->logout();
        session()->forget(['customer_key', 'claims', 'cart']);
        session()->regenerate(true);
    }

    /** Garde en mémoire une commande vue sans compte, pour la rattacher à la connexion. */
    public function remember(Order|CustomRequest $record): void
    {
        if ($this->user() || $record->customer_id) {
            return;
        }
        $claim = [$record instanceof Order ? 'order' : 'custom', $record->token];
        $claims = array_filter(session('claims', []), fn (array $c) => $c !== $claim);
        session(['claims' => array_slice([...$claims, $claim], -10)]);
    }

    public function claim(string $type, string $token): void
    {
        $model = $type === 'order' ? Order::class : CustomRequest::class;
        $model::whereNull('customer_id')->where('token', $token)->update(['customer_id' => $this->user()->id]);
    }
}
