<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Order;
use App\Models\ProductVariant;
use Database\Seeders\DemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Arr;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\User as GoogleUser;
use Tests\TestCase;

class AccountTest extends TestCase
{
    use RefreshDatabase;

    private const PASSWORD = 'motdepasse1';

    private function customer(array $extra = []): Customer
    {
        return Customer::create([...['name' => 'Amal', 'email' => 'amal@exemple.tn', 'phone' => '20123456', 'password' => self::PASSWORD], ...$extra]);
    }

    private function order(array $extra = []): Order
    {
        $this->post('/fr/panier', ['variant_id' => ProductVariant::first()->id, 'quantity' => 1]);
        $this->post('/fr/commande', ['fulfilment' => 'delivery', 'customer_name' => 'Amal', 'phone' => '20123456', 'governorate' => 'Tunis', 'city' => 'Tunis', 'address' => 'Rue test', ...$extra])->assertSessionHasNoErrors();

        return Order::latest('id')->firstOrFail();
    }

    private function google(string $email, bool $verified = true, string $id = 'g1'): void
    {
        config(['services.google.client_id' => 'x', 'services.google.client_secret' => 'y']);
        Socialite::fake('google', (new GoogleUser)->setRaw(['email_verified' => $verified])->map(['id' => $id, 'name' => 'Amal', 'email' => $email]));
    }

    public function test_pages_open_in_three_languages(): void
    {
        foreach (['fr', 'ar', 'en'] as $locale) {
            foreach (['connexion', 'inscription', 'mot-de-passe'] as $page) {
                $this->get("/$locale/compte/$page")->assertOk()->assertDontSee('account.')->assertDontSee('/compte/google');
            }
            $this->assertSame(array_keys(Arr::dot(__('account', [], 'fr'))), array_keys(Arr::dot(__('account', [], $locale))));
        }
        $this->get('/fr/compte')->assertRedirect('/fr/compte/connexion');
        $this->actingAs($this->customer(), 'customer')->withSession(['customer_key' => Customer::first()->session_key]);
        $this->get('/ar/compte')->assertOk()->assertSee('Amal')->assertDontSee('account.');
    }

    public function test_register_and_login_by_phone_or_email(): void
    {
        $this->post('/fr/compte/inscription', ['name' => 'A', 'password' => self::PASSWORD])->assertSessionHasErrors('email');
        $this->post('/fr/compte/inscription', ['name' => 'A', 'phone' => 'abc', 'password' => self::PASSWORD])->assertSessionHasErrors('phone');
        $this->post('/fr/compte/inscription', ['name' => 'A', 'phone' => '+216 20 123 456', 'password' => self::PASSWORD])->assertRedirect('/fr/compte');
        $this->assertAuthenticated('customer');
        $this->assertGuest('web');
        $this->get('/admin')->assertRedirect('/admin/login');
        $this->post('/fr/compte/deconnexion');
        $this->assertGuest('customer');

        Customer::first()->update(['email' => 'amal@exemple.tn']);
        foreach (['20 123 456', 'AMAL@exemple.tn'] as $login) {
            $this->post('/fr/compte/connexion', ['login' => $login, 'password' => 'faux'])->assertSessionHasErrors('login');
            $this->post('/fr/compte/connexion', ['login' => $login, 'password' => self::PASSWORD])->assertRedirect('/fr/compte');
            $this->post('/fr/compte/deconnexion');
        }
        $this->post('/fr/compte/inscription', ['name' => 'B', 'phone' => '20123456', 'password' => self::PASSWORD])->assertSessionHasErrors('phone');
        for ($i = 0; $i < 5; $i++) {
            $this->post('/fr/compte/connexion', ['login' => '20123456', 'password' => 'faux']);
        }
        $this->post('/fr/compte/connexion', ['login' => '20123456', 'password' => self::PASSWORD])->assertSessionHasErrors('login');
    }

    public function test_orders_join_the_account_only_with_proof(): void
    {
        $this->seed(DemoSeeder::class);
        // Commande d'un inconnu avec le même téléphone et le même e-mail : pas de preuve.
        $foreign = $this->order(['email' => 'amal@exemple.tn']);
        $this->flushSession();
        // Commande ouverte dans ce navigateur : rattachée à l'inscription.
        $mine = $this->order();
        $this->get("/fr/commande/{$mine->token}")->assertSee('Créer un compte');
        $this->post('/fr/compte/inscription', ['name' => 'Amal', 'phone' => '20123456', 'email' => 'amal@exemple.tn', 'password' => self::PASSWORD]);
        $customer = Customer::firstOrFail();
        $this->assertSame($customer->id, $mine->refresh()->customer_id);
        $this->assertNull($foreign->refresh()->customer_id);
        $this->get('/fr/compte')->assertSee($mine->number)->assertDontSee($foreign->number);

        // Commande en étant connecté, adresse gardée pour la suite.
        $next = $this->order();
        $this->assertSame($customer->id, $next->customer_id);
        $this->assertSame('Rue test', $customer->refresh()->address);

        // L'adresse e-mail confirmée est une preuve.
        $url = "/fr/compte/confirmer/{$customer->id}";
        $this->get("$url?hash=".sha1($customer->email))->assertSessionHasErrors('link');
        $customer->confirmEmail();
        $this->assertSame($customer->id, $foreign->refresh()->customer_id);
    }

    public function test_reset_link_works_once_and_closes_other_sessions(): void
    {
        $customer = $this->customer();
        $this->post('/fr/compte/mot-de-passe', ['email' => 'inconnu@exemple.tn'])->assertSessionHas('status');
        $this->post('/fr/compte/mot-de-passe', ['email' => 'amal@exemple.tn'])->assertSessionHas('status');
        $url = $customer->resetUrl(true);
        $this->assertStringStartsWith(config('app.url'), $url);
        $path = substr($url, strlen(rtrim(config('app.url'), '/')));

        $this->post('/fr/compte/connexion', ['login' => '20123456', 'password' => self::PASSWORD]);
        $old = session('customer_key');
        $this->get($path)->assertOk();
        $this->get(str_replace("/{$customer->id}?", '/999?', $path))->assertNotFound();
        $this->get($path.'x')->assertRedirect('/fr/compte/mot-de-passe');
        $this->post($path, ['password' => 'nouveaumotdepasse'])->assertRedirect('/fr/compte');
        $this->assertNotNull($customer->refresh()->email_verified_at);
        $this->post($path, ['password' => 'encoreunautre'])->assertRedirect('/fr/compte/mot-de-passe');

        $this->withSession(['customer_key' => $old])->get('/fr/compte')->assertRedirect('/fr/compte/connexion');
    }

    public function test_changing_access_needs_the_password(): void
    {
        $this->customer();
        $this->post('/fr/compte/connexion', ['login' => '20123456', 'password' => self::PASSWORD]);
        $this->post('/fr/compte/acces', ['email' => 'pirate@exemple.tn', 'current_password' => 'faux'])->assertSessionHasErrors('current_password');
        $this->assertSame('amal@exemple.tn', Customer::first()->email);
        $this->post('/fr/compte/acces', ['phone' => '20123456', 'email' => 'autre@exemple.tn', 'new_password' => 'nouveaumotdepasse', 'current_password' => self::PASSWORD])->assertSessionHasNoErrors();
        $this->get('/fr/compte')->assertOk()->assertSee('autre@exemple.tn');
    }

    public function test_google_login(): void
    {
        $this->get('/fr/compte/google')->assertNotFound();
        $this->google('amal@exemple.tn', false);
        $this->get('/compte/google/retour?code=x')->assertRedirect('/fr/compte/connexion');
        $this->assertGuest('customer');

        $this->google('amal@exemple.tn');
        $this->get('/fr/compte/connexion')->assertSee('/fr/compte/google');
        $this->get('/compte/google/retour?code=x')->assertRedirect('/fr/compte');
        $this->assertAuthenticated('customer');
        $this->assertNotNull(Customer::firstOrFail()->email_verified_at);
        $this->get('/compte/google/retour?code=x');
        $this->assertSame(1, Customer::count());
    }

    public function test_google_takes_back_an_account_created_by_someone_else(): void
    {
        $squatted = $this->customer();
        $this->google('amal@exemple.tn');
        $this->get('/compte/google/retour?code=x');
        $this->assertNull($squatted->refresh()->password);
        $this->post('/fr/compte/deconnexion');
        $this->post('/fr/compte/connexion', ['login' => 'amal@exemple.tn', 'password' => self::PASSWORD])->assertSessionHasErrors('login');
    }
}
