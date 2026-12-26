<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Enums\Role;
use App\Filament\Resources\PromoCodes\Pages\ManagePromoCodes;
use App\Filament\Resources\Promotions\Pages\ManagePromotions;
use App\Models\Order;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\PromoCode;
use App\Models\Promotion;
use App\Models\Setting;
use App\Models\Store;
use App\Models\User;
use App\Services\OrderService;
use App\Services\Promotions;
use Database\Seeders\DemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Arr;
use Illuminate\Testing\TestResponse;
use Livewire\Livewire;
use Tests\TestCase;

class PromotionTest extends TestCase
{
    use RefreshDatabase;

    private Product $product;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DemoSeeder::class);
        $this->product = Product::firstWhere('slug', 'hoodies-exemple');
        $this->product->update(['price' => 89000]);
        Setting::put('shipping_fee', '7000');
    }

    private function promotion(array $extra = []): Promotion
    {
        $promotion = Promotion::create([...['name' => 'Test', 'percent' => 15, 'scope' => 'all', 'starts_at' => now()->subDay(), 'ends_at' => now()->addDay()], ...$extra]);
        app(Promotions::class)->flush();

        return $promotion;
    }

    private function code(array $extra = []): PromoCode
    {
        return PromoCode::create([...['code' => 'be10', 'type' => 'percent', 'percent' => 10], ...$extra])->refresh();
    }

    private function fill(int $quantity = 1): void
    {
        $this->post('/fr/panier', ['variant_id' => $this->product->variants()->first()->id, 'quantity' => $quantity])->assertSessionHasNoErrors();
    }

    private function order(array $extra = []): TestResponse
    {
        return $this->from('/fr/commande')->post('/fr/commande', [...['fulfilment' => 'delivery', 'customer_name' => 'Test', 'phone' => '20123456', 'governorate' => 'Tunis', 'city' => 'Tunis', 'address' => 'Rue test'], ...$extra]);
    }

    public function test_texts_have_the_same_shape_in_every_language(): void
    {
        $keys = fn (string $l) => array_keys(Arr::dot(require lang_path("$l/promo.php")));
        $this->assertSame($keys('fr'), $keys('ar'));
        $this->assertSame($keys('fr'), $keys('en'));
    }

    public function test_strongest_running_promotion_applies_alone(): void
    {
        $this->assertSame(89000, $this->product->reduced());
        $this->promotion();
        $this->assertSame(75600, $this->product->reduced());
        $this->promotion(['percent' => 20, 'scope' => 'products'])->products()->attach($this->product);
        $this->promotion(['percent' => 50, 'starts_at' => now()->addHour()]);
        $this->promotion(['percent' => 60, 'ends_at' => now()->subHour()]);
        $this->promotion(['percent' => 70, 'is_active' => false]);
        $this->promotion(['percent' => 80, 'scope' => 'categories'])->categories()->attach(Product::where('category_id', '!=', $this->product->category_id)->first()->category_id);
        app(Promotions::class)->flush();
        $this->assertSame(71200, $this->product->reduced());
    }

    public function test_promotion_shows_everywhere_and_is_charged(): void
    {
        $this->get('/fr/promotions')->assertRedirect('/fr/articles');
        $this->get('/fr')->assertDontSee('/fr/promotions');
        $this->promotion(['scope' => 'products', 'percent' => 20])->products()->attach($this->product);
        app(Promotions::class)->flush();

        $this->get('/fr')->assertSee('/fr/promotions');
        $this->get('/fr/promotions')->assertOk()->assertSee('71,200')->assertSee('89,000')->assertDontSee('Casquette (');
        $this->get('/ar/article/hoodies-exemple')->assertOk()->assertSee('71,200')->assertSee(now()->addDay()->format('d/m/Y'))->assertSee('"price":71.2', false)->assertDontSee('promo.');
        $this->get('/sitemap.xml')->assertSee('/fr/promotions');

        $this->fill(2);
        $this->order()->assertSessionHasNoErrors();
        $this->assertSame([142400, 0, 149400], array_values(Order::first()->only(['subtotal', 'discount', 'total'])));
        $this->assertSame(71200, Order::first()->items->first()->unit_price);
    }

    public function test_code_is_applied_and_kept_on_the_order(): void
    {
        $this->fill();
        $this->get('/fr/panier')->assertDontSee('id="code"', false);
        $code = $this->code();
        $this->get('/fr/panier')->assertSee('id="code"', false);
        $this->post('/fr/panier/code', ['code' => ' Be 10 '])->assertSessionHasNoErrors();
        $this->get('/fr/panier')->assertSee('8,900')->assertSee('80,100');
        $this->get('/fr/commande')->assertSee('87,100')->assertSee('name="shown[delivery]" value="87100"', false);
        $url = $this->order(['shown' => ['delivery' => 87100, 'pickup' => 80100]])->assertSessionHasNoErrors()->headers->get('Location');
        $this->assertSame(['BE10', 8900, 87100], array_values(Order::first()->only(['promo_code', 'discount', 'total'])));
        $this->get($url)->assertSee('BE10')->assertSee('8,900');

        $code->delete();
        $this->assertSame('BE10', Order::first()->promo_code);
        $this->fill();
        $this->get('/fr/panier')->assertDontSee('BE10');
    }

    public function test_code_rules(): void
    {
        $this->fill();
        $refused = fn (string $error) => $this->post('/fr/panier/code', ['code' => 'BE10'])->assertSessionHasErrors(['code' => $error]);
        $refused(__('promo.errors.unknown', [], 'fr'));
        $code = $this->code(['min_subtotal' => 100000]);
        $this->post('/fr/panier/code', ['code' => 'BE10'])->assertSessionHasErrors('code');
        $code->update(['min_subtotal' => null, 'ends_at' => now()->subMinute()]);
        $refused(__('promo.errors.unknown', [], 'fr'));
        $code->update(['ends_at' => null]);
        $this->promotion();
        $refused(__('promo.errors.promotions', [], 'fr'));
        $code->update(['with_promotions' => true]);
        $this->post('/fr/panier/code', ['code' => 'BE10'])->assertSessionHasNoErrors();
        $this->get('/fr/panier')->assertSee('7,600');
        $code->update(['type' => 'amount', 'amount' => 500000]);
        $this->get('/fr/panier')->assertSee('0,000');
    }

    public function test_code_is_limited_by_phone_and_by_count(): void
    {
        $code = $this->code(['max_uses' => 2]);
        $use = function (string $phone) {
            $this->fill();
            $this->post('/fr/panier/code', ['code' => 'BE10']);

            return $this->order(['phone' => $phone]);
        };
        $use('20123456')->assertSessionHasNoErrors();
        $use('+216 20 123 456')->assertRedirect('/fr/commande')->assertSessionHasErrors('order');
        // Le code est retiré : le client voit le prix plein et peut valider.
        $this->get('/fr/commande')->assertSee('96,000');
        $this->order()->assertSessionHasNoErrors();
        $this->assertNull(Order::latest('id')->first()->promo_code);

        $use('20999999')->assertSessionHasNoErrors();
        $this->fill();
        $this->post('/fr/panier/code', ['code' => 'BE10'])->assertSessionHasErrors('code');
        app(OrderService::class)->advance(Order::first(), OrderStatus::Cancelled);
        $this->assertSame(1, $code->uses()->count());
        $this->post('/fr/panier/code', ['code' => 'BE10'])->assertSessionHasNoErrors();
    }

    public function test_free_shipping_code_is_not_used_by_a_pickup(): void
    {
        $code = $this->code(['type' => 'shipping', 'percent' => null, 'once_per_phone' => false]);
        $this->fill();
        $this->post('/fr/panier/code', ['code' => 'BE10']);
        $this->order(['fulfilment' => 'pickup', 'pickup_store_id' => Store::first()->id, 'shown' => ['pickup' => 89000]])->assertSessionHasNoErrors();
        $this->assertSame(0, $code->uses()->count());

        $this->fill();
        $this->post('/fr/panier/code', ['code' => 'BE10']);
        $this->order(['shown' => ['delivery' => 89000]])->assertSessionHasNoErrors();
        $this->assertSame(1, $code->uses()->count());
        $this->assertSame([0, 89000], array_values(Order::latest('id')->first()->only(['shipping_fee', 'total'])));
    }

    public function test_customer_never_pays_a_total_that_was_not_shown(): void
    {
        $promotion = $this->promotion();
        $this->fill();
        $this->get('/fr/commande')->assertSee('value="82600"', false);
        $promotion->update(['ends_at' => now()->subSecond()]);
        app(Promotions::class)->flush();
        $this->order(['shown' => ['delivery' => 82600]])->assertRedirect('/fr/commande')->assertSessionHasErrors('order');
        $this->assertSame(0, Order::count());
        $this->order(['shown' => ['delivery' => 96000]])->assertSessionHasNoErrors();
    }

    public function test_admin_creates_promotions_and_codes(): void
    {
        $this->actingAs(User::factory()->create(['role' => Role::Admin]));
        Livewire::test(ManagePromotions::class)
            ->callAction('create', ['name' => 'Hiver', 'percent' => 20, 'scope' => 'products', 'products' => [], 'starts_at' => now(), 'ends_at' => now()->subDay()])
            ->assertHasFormErrors(['products', 'ends_at']);
        Livewire::test(ManagePromotions::class)
            ->callAction('create', ['name' => 'Hiver', 'percent' => 20, 'scope' => 'products', 'products' => [$this->product->id], 'starts_at' => now()->subMinute(), 'ends_at' => now()->addDay()])
            ->assertHasNoFormErrors()->assertSee('En cours');
        app(Promotions::class)->flush();
        $this->assertSame(71200, $this->product->reduced());

        Livewire::test(ManagePromoCodes::class)
            ->callAction('create', ['code' => 'ete5', 'type' => 'amount', 'amount' => 5, 'once_per_phone' => true])
            ->assertHasNoFormErrors()->assertSee('ETE5');
        $this->assertSame(5000, PromoCode::first()->amount);
        Livewire::test(ManagePromoCodes::class)->callAction('create', ['code' => 'ETE5', 'type' => 'shipping'])->assertHasFormErrors(['code']);

        $this->actingAs(User::factory()->create(['role' => Role::Seller, 'store_id' => Store::first()->id]));
        $this->get('/admin/promo-codes')->assertForbidden();
        $this->assertNotNull(ProductVariant::first());
    }
}
