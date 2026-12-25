<?php

namespace Tests\Feature;

use App\Enums\Fulfilment;
use App\Enums\OrderStatus;
use App\Enums\Role;
use App\Filament\Pages\ShopSettings;
use App\Filament\Resources\Orders\Pages\ViewOrder;
use App\Filament\Resources\StockLevels\Pages\ListStockLevels;
use App\Filament\Resources\Users\Pages\CreateUser;
use App\Filament\Resources\Users\Pages\EditUser;
use App\Models\Order;
use App\Models\ProductVariant;
use App\Models\Setting;
use App\Models\StockLevel;
use App\Models\Store;
use App\Models\User;
use App\Services\OrderService;
use App\Services\StockService;
use Database\Seeders\DemoSeeder;
use Filament\Actions\Testing\TestAction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Tests\TestCase;

class OrderTest extends TestCase
{
    use RefreshDatabase;

    private Store $a;

    private Store $b;

    private ProductVariant $v1;

    private ProductVariant $v2;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DemoSeeder::class);
        [$this->a, $this->b] = Store::orderBy('id')->get()->all();
        [$this->v1, $this->v2] = ProductVariant::orderBy('id')->take(2)->get()->all();
    }

    private function user(Role $role, ?Store $store = null): User
    {
        $user = User::factory()->create();
        $user->forceFill(['role' => $role, 'store_id' => $store?->id])->save();

        return $user;
    }

    private function place(array $lines, Fulfilment $mode = Fulfilment::Delivery, ?Store $store = null): Order
    {
        return app(OrderService::class)->place(['customer_name' => 'Test', 'phone' => '20000000'], $mode, $lines, $store);
    }

    private function quantity(Store $store, ProductVariant $variant): int
    {
        return StockLevel::where(['store_id' => $store->id, 'product_variant_id' => $variant->id])->value('quantity');
    }

    public function test_order_takes_stock_and_cancelling_returns_it_once(): void
    {
        Setting::put('shipping_fee', '7000');
        $order = $this->place([$this->v1->id => 2]);
        $this->assertSame([2000, 7000, 9000], [$order->subtotal, $order->shipping_fee, $order->total]);
        $this->assertSame(3, $this->quantity($this->a, $this->v1));

        $stale = Order::find($order->id);
        app(OrderService::class)->advance($order, OrderStatus::Cancelled);
        $this->assertSame(5, $this->quantity($this->a, $this->v1));

        $this->expectException(ValidationException::class);
        app(OrderService::class)->advance($stale, OrderStatus::Cancelled);
    }

    public function test_one_store_is_preferred_then_items_are_split(): void
    {
        app(StockService::class)->setCount($this->a, $this->v2, 0);
        $order = $this->place([$this->v1->id => 1, $this->v2->id => 1]);
        $this->assertSame([$this->b->id], $order->items()->pluck('store_id')->unique()->values()->all());

        app(StockService::class)->setCount($this->b, $this->v1, 0);
        $order = $this->place([$this->v1->id => 1, $this->v2->id => 1]);
        $this->assertSame([$this->a->id, $this->b->id], $order->items()->orderBy('product_variant_id')->pluck('store_id')->all());
    }

    public function test_only_shipping_stores_are_used(): void
    {
        $this->a->update(['ships_online' => false]);
        $this->assertSame($this->b->id, $this->place([$this->v1->id => 1])->items()->value('store_id'));
    }

    public function test_refused_order_changes_nothing(): void
    {
        try {
            $this->place([$this->v1->id => 1, $this->v2->id => 6]);
            $this->fail('Commande acceptée');
        } catch (ValidationException) {
            $this->assertSame(0, Order::count());
            $this->assertSame(5, $this->quantity($this->a, $this->v1));
        }
    }

    public function test_staff_see_only_their_store(): void
    {
        $mine = $this->place([$this->v1->id => 1], Fulfilment::Pickup, $this->a);
        $other = $this->place([$this->v1->id => 1], Fulfilment::Pickup, $this->b);

        foreach ([Role::Manager, Role::Seller] as $role) {
            $this->actingAs($this->user($role, $this->a));
            $this->get('/admin/orders')->assertOk()->assertSee($mine->number)->assertDontSee($other->number);
            $this->get("/admin/orders/{$mine->id}")->assertOk();
            $this->get("/admin/orders/{$other->id}")->assertNotFound();
            $this->get('/admin/stock-levels')->assertOk();
            foreach (['products', 'products/create', 'stores', 'categories', 'colors', 'users', 'users/create', 'reglages'] as $path) {
                $this->get("/admin/$path")->assertForbidden();
            }
        }
        $this->actingAs($this->user(Role::Seller))->get('/admin')->assertForbidden();
    }

    public function test_manager_counts_stock_but_seller_cannot(): void
    {
        $level = StockLevel::where(['store_id' => $this->a->id, 'product_variant_id' => $this->v1->id])->first();
        $this->actingAs($this->user(Role::Seller, $this->a));
        Livewire::test(ListStockLevels::class)->assertActionHidden(TestAction::make('count')->table($level));

        $this->actingAs($this->user(Role::Manager, $this->a));
        Livewire::test(ListStockLevels::class)->callAction(TestAction::make('count')->table($level), ['quantity' => 9])->assertHasNoFormErrors();
        $this->assertSame(9, $level->fresh()->quantity);
        Livewire::test(ListStockLevels::class)->callAction(TestAction::make('transfer')->table($level), ['to' => $this->b->id, 'quantity' => 4])->assertHasNoFormErrors();
        $this->assertSame([5, 9], [$level->fresh()->quantity, $this->quantity($this->b, $this->v1)]);
    }

    public function test_order_moves_through_its_steps(): void
    {
        $order = $this->place([$this->v1->id => 1], Fulfilment::Pickup, $this->a);
        $this->actingAs($this->user(Role::Seller, $this->a));
        foreach (['confirmed', 'ready', 'completed'] as $step) {
            Livewire::test(ViewOrder::class, ['record' => $order->id])->assertActionHidden('shipped')->callAction($step);
            $this->assertSame($step, $order->fresh()->status->value);
        }
        $this->assertSame(4, $order->events()->count());
    }

    public function test_admin_manages_staff_and_settings(): void
    {
        $admin = $this->user(Role::Admin);
        $this->actingAs($admin);
        Livewire::test(CreateUser::class)
            ->fillForm(['name' => 'Vendeur', 'email' => 'v@example.com', 'password' => 'motdepasse-long', 'role' => Role::Seller, 'store_id' => $this->a->id])
            ->call('create')->assertHasNoFormErrors();
        $seller = User::where('email', 'v@example.com')->firstOrFail();
        $this->assertSame([Role::Seller, $this->a->id], [$seller->role, $seller->store_id]);

        Livewire::test(EditUser::class, ['record' => $admin->id])->call('save')->assertHasNoFormErrors();
        $this->assertSame(Role::Admin, $admin->fresh()->role);

        $this->get('/admin/reglages')->assertOk();
        Livewire::test(ShopSettings::class)->fillForm(['shipping_fee' => '7.500'])->call('save')->assertHasNoFormErrors();
        $this->assertSame('7500', Setting::get('shipping_fee'));
    }
}
