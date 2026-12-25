<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\Setting;
use App\Models\StockLevel;
use App\Models\Store;
use Database\Seeders\DemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SiteTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DemoSeeder::class);
    }

    private function customer(array $extra = []): array
    {
        return [...['fulfilment' => 'delivery', 'customer_name' => 'Test', 'phone' => '+216 20 123 456', 'governorate' => 'Tunis', 'city' => 'Tunis', 'address' => 'Rue test'], ...$extra];
    }

    public function test_every_page_opens_in_three_languages(): void
    {
        $this->get('/')->assertRedirect('/fr');
        $this->get('/de')->assertNotFound();
        foreach (['fr' => 'ltr', 'ar' => 'rtl', 'en' => 'ltr'] as $locale => $dir) {
            foreach (['', '/articles', '/rayon/femme', '/rayon/accessoires', '/categorie/hoodies', '/article/hoodies-exemple', '/magasins', '/panier'] as $path) {
                $this->get("/$locale$path")->assertOk()->assertSee("dir=\"$dir\"", false)->assertDontSee('>site.', false);
            }
        }
        $this->assertSame(array_keys(__('site', [], 'fr')), array_keys(__('site', [], 'ar')));
        $this->assertSame(array_keys(__('site', [], 'fr')), array_keys(__('site', [], 'en')));
    }

    public function test_departments_filter_and_drafts_stay_hidden(): void
    {
        $this->get('/fr/rayon/accessoires')->assertSee('Casquette')->assertDontSee('Hoodie (');
        $this->get('/fr/rayon/enfant')->assertDontSee('Hoodie (');
        Product::where('slug', 'hoodies-exemple')->update(['is_published' => false]);
        $this->get('/fr/article/hoodies-exemple')->assertNotFound();
        $this->get('/fr/articles')->assertDontSee('Hoodie (');
    }

    public function test_customer_orders_with_delivery(): void
    {
        Setting::put('shipping_fee', '7000');
        $variant = ProductVariant::first();
        $this->post('/ar/panier', ['variant_id' => $variant->id, 'quantity' => 2])->assertRedirect('/ar/panier');
        $this->get('/ar/panier')->assertOk()->assertSee('2,000');
        $this->get('/ar/commande')->assertOk()->assertSee('9,000');

        $response = $this->post('/ar/commande', $this->customer());
        $order = Order::firstOrFail();
        $response->assertRedirect("/ar/commande/{$order->token}");
        $this->assertSame(['20123456', 9000, 'ar'], [$order->phone, $order->total, $order->locale]);
        $this->assertSame('Hoodie (exemple)', $order->items->first()->product_name);
        $this->get("/ar/commande/{$order->token}")->assertOk()->assertSee($order->number);
        $this->get('/ar/commande')->assertRedirect('/ar/panier');
        $this->get('/ar/commande/autre')->assertNotFound();
    }

    public function test_customer_orders_with_pickup(): void
    {
        $variant = ProductVariant::first();
        $store = Store::latest('id')->first();
        $this->post('/fr/panier', ['variant_id' => $variant->id, 'quantity' => 1]);
        $this->post('/fr/commande', ['fulfilment' => 'pickup', 'pickup_store_id' => $store->id, 'customer_name' => 'Test', 'phone' => '20123456'])->assertSessionHasNoErrors();
        $this->assertSame($store->id, Order::firstOrFail()->pickup_store_id);
        $this->assertSame(4, StockLevel::where(['store_id' => $store->id, 'product_variant_id' => $variant->id])->value('quantity'));
    }

    public function test_bad_input_is_refused_and_cart_kept(): void
    {
        $variant = ProductVariant::first();
        $this->post('/fr/panier', ['variant_id' => $variant->id, 'quantity' => 6])->assertSessionHasErrors('quantity');
        $this->post('/fr/panier', ['variant_id' => $variant->id, 'quantity' => 5]);
        $this->post('/fr/commande', ['fulfilment' => 'delivery', 'phone' => '123'])->assertSessionHasErrors(['customer_name', 'phone', 'governorate', 'city', 'address']);
        $this->post('/fr/commande', ['fulfilment' => 'pickup', 'customer_name' => 'T', 'phone' => '20123456'])->assertSessionHasErrors(['pickup_store_id']);

        StockLevel::query()->update(['quantity' => 1]);
        $this->post('/fr/commande', $this->customer())->assertSessionHasErrors('order');
        $this->assertSame(0, Order::count());
        $this->assertSame([$variant->id => 5], session('cart'));
        $this->post("/fr/panier/{$variant->id}", ['quantity' => 0]);
        $this->assertSame([], session('cart'));
    }
}
