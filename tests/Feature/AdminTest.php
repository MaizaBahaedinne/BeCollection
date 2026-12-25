<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Filament\Pages\Profile;
use App\Models\Customer;
use App\Models\Order;
use App\Models\ProductVariant;
use App\Models\Store;
use App\Models\User;
use Database\Seeders\DemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;
use Tests\TestCase;

class AdminTest extends TestCase
{
    use RefreshDatabase;

    private function user(Role $role, ?Store $store = null): User
    {
        $user = User::factory()->create();
        $user->forceFill(['role' => $role, 'store_id' => $store?->id])->save();

        return $user;
    }

    public function test_menu_is_grouped_and_respects_roles(): void
    {
        $this->seed(DemoSeeder::class);
        Customer::create(['name' => 'Amal', 'phone' => '20123456']);
        $this->actingAs($this->user(Role::Admin));
        $this->get('/admin')->assertOk()->assertSeeInOrder(['Ventes', 'For You', 'Catalogue', 'Magasins', 'Administration'])->assertSee('Mon profil')->assertSee('Mot de passe');
        $this->get('/admin/clients')->assertOk()->assertSee('Amal');
    }

    public function test_seller_sees_only_the_store_menu(): void
    {
        $this->seed(DemoSeeder::class);
        $this->actingAs($this->user(Role::Seller, Store::first()));
        $this->get('/admin')->assertOk()->assertDontSee('Catalogue')->assertDontSee('Prix For You');
        $this->get('/admin/clients')->assertForbidden();
    }

    public function test_new_order_notifies_admins_and_the_right_store(): void
    {
        $this->seed(DemoSeeder::class);
        [$a, $b] = Store::orderBy('id')->get()->all();
        $admin = $this->user(Role::Admin);
        $here = $this->user(Role::Manager, $a);
        $other = $this->user(Role::Seller, $b);
        $this->post('/fr/panier', ['variant_id' => ProductVariant::first()->id, 'quantity' => 1]);
        $this->post('/fr/commande', ['fulfilment' => 'pickup', 'pickup_store_id' => $a->id, 'customer_name' => 'Test', 'phone' => '20123456'])->assertSessionHasNoErrors();
        $this->assertSame([1, 1, 0], [$admin->notifications()->count(), $here->notifications()->count(), $other->notifications()->count()]);
        $this->assertStringContainsString(Order::first()->number, $admin->notifications()->first()->data['title']);
    }

    public function test_member_changes_own_password(): void
    {
        $user = $this->user(Role::Admin);
        $this->actingAs($user);
        $this->get('/admin/profile')->assertOk();
        $form = ['name' => 'Nouveau nom', 'password' => 'un-long-mot-de-passe', 'passwordConfirmation' => 'un-long-mot-de-passe'];
        Livewire::test(Profile::class)->fillForm([...$form, 'currentPassword' => 'faux'])->call('save')->assertHasFormErrors(['currentPassword']);
        Livewire::test(Profile::class)->fillForm([...$form, 'currentPassword' => 'password'])->call('save')->assertHasNoFormErrors();
        $this->assertTrue(Hash::check('un-long-mot-de-passe', $user->refresh()->password));
        $this->assertSame('Nouveau nom', $user->name);
    }
}
