<?php

namespace Database\Seeders;

use App\Enums\Fulfilment;
use App\Models\Order;
use App\Models\ProductVariant;
use App\Models\Store;
use App\Services\OrderService;
use Illuminate\Database\Seeder;
use RuntimeException;

/** Deux commandes d'exemple. À ne jamais lancer en ligne. */
class DemoOrderSeeder extends Seeder
{
    public function run(OrderService $orders): void
    {
        if (app()->isProduction() || Order::exists()) {
            throw new RuntimeException('Refusé : site en production ou commandes déjà présentes.');
        }
        [$a, $b] = ProductVariant::orderBy('id')->take(2)->pluck('id');
        $customer = ['customer_name' => 'Client exemple', 'phone' => '00 000 000'];
        $orders->place([...$customer, 'address' => 'Adresse exemple', 'city' => 'Tunis', 'governorate' => 'Tunis'], Fulfilment::Delivery, [$a => 1, $b => 1]);
        $orders->place($customer, Fulfilment::Pickup, [$a => 1], Store::where('pickup_enabled', true)->orderByDesc('id')->firstOrFail());
    }
}
