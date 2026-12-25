<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Filament\Resources\Products\Pages\CreateProduct;
use App\Filament\Resources\Products\Pages\EditProduct;
use App\Filament\Resources\Products\RelationManagers\VariantsRelationManager;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\StockLevel;
use App\Models\StockMovement;
use App\Models\Store;
use App\Models\User;
use App\Services\StockService;
use Database\Seeders\DemoSeeder;
use Filament\Actions\Testing\TestAction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Tests\TestCase;

class CatalogTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DemoSeeder::class);
    }

    private function admin(): User
    {
        $user = User::factory()->create();
        $user->role = Role::Admin;
        $user->save();

        return $user;
    }

    private function quantity(Store $store, ProductVariant $variant): int
    {
        return StockLevel::where(['store_id' => $store->id, 'product_variant_id' => $variant->id])->value('quantity');
    }

    public function test_transfer_moves_stock_and_keeps_history(): void
    {
        [$a, $b] = Store::all()->all();
        $variant = ProductVariant::first();
        $before = StockMovement::count();

        app(StockService::class)->transfer($b, $a, $variant, 2);

        $this->assertSame([7, 3], [$this->quantity($a, $variant), $this->quantity($b, $variant)]);
        $this->assertSame($before + 2, StockMovement::count());
    }

    public function test_transfer_refuses_more_than_available(): void
    {
        [$a, $b] = Store::all()->all();
        $variant = ProductVariant::first();
        try {
            app(StockService::class)->transfer($a, $b, $variant, 6);
            $this->fail('Transfert accepté');
        } catch (ValidationException) {
            $this->assertSame([5, 5], [$this->quantity($a, $variant), $this->quantity($b, $variant)]);
        }
    }

    public function test_duplicate_variant_is_refused(): void
    {
        $this->expectException(ValidationException::class);
        ProductVariant::create([...ProductVariant::first()->only('product_id', 'color_id', 'size'), 'sku' => 'DOUBLE']);
    }

    public function test_only_admin_opens_the_panel(): void
    {
        $this->get('/admin')->assertRedirect('/admin/login');
        $this->actingAs(User::factory()->create())->get('/admin')->assertForbidden();
        $this->actingAs($this->admin());
        $product = Product::first();
        foreach (['', '/products', '/products/create', "/products/{$product->id}/edit", '/stores', '/stores/create', '/stores/1/edit', '/categories', '/categories/create', '/categories/1/edit', '/colors', '/colors/create', '/colors/1/edit'] as $path) {
            $this->get('/admin'.$path)->assertOk();
        }
    }

    public function test_price_is_typed_in_dinars_and_stored_in_millimes(): void
    {
        $this->actingAs($this->admin());
        Livewire::test(CreateProduct::class)
            ->fillForm(['name' => ['fr' => 'Test'], 'slug' => 'test', 'category_id' => Category::first()->id, 'price' => '89.900', 'audiences' => ['homme']])
            ->call('create')->assertHasNoFormErrors();
        $product = Product::where('slug', 'test')->firstOrFail();
        $this->assertSame(89900, $product->price);
        $this->assertSame(['homme'], $product->audiences);

        Livewire::test(EditProduct::class, ['record' => $product->id])->call('save')->assertHasNoFormErrors();
        $this->assertSame(89900, $product->fresh()->price);
    }

    public function test_admin_generates_sizes_and_counts_stock(): void
    {
        $this->actingAs($this->admin());
        $product = Product::first();
        $page = Livewire::test(VariantsRelationManager::class, ['ownerRecord' => $product, 'pageClass' => EditProduct::class]);
        $page->callAction(TestAction::make('generate')->table(), ['colors' => [1], 'sizes' => ['M', 'XXL']])->assertHasNoFormErrors();
        $this->assertSame(9, $product->variants()->count());

        $variant = $product->variants()->where('size', 'XXL')->firstOrFail();
        $page->callAction(TestAction::make('count')->table($variant), ['store_id' => 1, 'quantity' => 12])->assertHasNoFormErrors();
        $this->assertSame(12, $this->quantity(Store::find(1), $variant));
    }
}
