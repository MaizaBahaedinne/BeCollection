<?php

namespace Tests\Feature;

use App\Enums\CustomStatus;
use App\Enums\OrderStatus;
use App\Enums\Role;
use App\Filament\Pages\ShopSettings;
use App\Mail\ShopMail;
use App\Models\CustomRequest;
use App\Models\Order;
use App\Models\ProductVariant;
use App\Models\Setting;
use App\Models\Store;
use App\Models\User;
use App\Services\OrderService;
use App\Services\ShopMailer;
use Database\Seeders\DemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Mail;
use Livewire\Livewire;
use RuntimeException;
use Tests\TestCase;

class MailTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DemoSeeder::class);
        $this->withoutDefer();
        config(['mail.from.address' => 'contact@boutique.test', 'app.url' => 'https://boutique.test']);
        $this->admin = User::factory()->create(['email' => 'admin@boutique.test']);
        $this->admin->forceFill(['role' => Role::Admin])->save();
        Mail::fake();
    }

    private function order(string $locale = 'fr', array $extra = []): Order
    {
        $this->post("/$locale/panier", ['variant_id' => ProductVariant::first()->id, 'quantity' => 1]);
        $this->post("/$locale/commande", [...['fulfilment' => 'delivery', 'customer_name' => 'Amal <b>', 'phone' => '20123456', 'email' => 'amal@boutique.test', 'governorate' => 'Tunis', 'city' => 'Tunis', 'address' => 'Rue test'], ...$extra])->assertRedirect();

        return Order::latest('id')->first();
    }

    private function custom(): CustomRequest
    {
        return CustomRequest::create(['token' => str_repeat('a', 40), 'number' => 'FY-00001', 'status' => CustomStatus::New, 'product_name' => 'Hoodie', 'shape' => 'hoodie', 'zone' => [], 'quantity' => 1, 'design' => [], 'images' => [], 'customer_name' => 'Amal', 'phone' => '20123456', 'email' => 'amal@boutique.test', 'locale' => 'en']);
    }

    public function test_texts_have_the_same_shape_in_every_language(): void
    {
        $keys = fn (string $l) => array_keys(Arr::dot(require lang_path("$l/mail.php")));
        $this->assertSame($keys('fr'), $keys('ar'));
        $this->assertSame($keys('fr'), $keys('en'));
    }

    public function test_customer_and_team_receive_the_order(): void
    {
        Setting::put('contact_email', 'service@boutique.test');
        $order = $this->order('ar');

        Mail::assertSent(ShopMail::class, 2);
        Mail::assertSent(ShopMail::class, function (ShopMail $mail) use ($order) {
            if (! $mail->hasTo('amal@boutique.test')) {
                return false;
            }
            $html = $mail->render();
            $this->assertStringContainsString('dir="rtl"', $html);
            $this->assertStringContainsString("https://boutique.test/ar/commande/{$order->token}", $html);
            $this->assertStringContainsString('د.ت', $html);
            $this->assertStringNotContainsString('Amal', $html);
            $this->assertStringNotContainsString('mail.', strip_tags($html));

            return $mail->hasReplyTo('service@boutique.test') && $mail->hasSubject(__('mail.order.new.0', ['number' => $order->number], 'ar'));
        });
        Mail::assertSent(ShopMail::class, fn (ShopMail $mail) => $mail->hasTo('admin@boutique.test')
            && str_contains($mail->render(), 'Amal &lt;b&gt;') && str_contains($mail->render(), "/admin/orders/{$order->id}") && ! str_contains($mail->render(), $order->token));
    }

    public function test_customer_follows_only_useful_steps(): void
    {
        $order = $this->order();
        Mail::fake();
        $service = app(OrderService::class);
        $service->advance($order, OrderStatus::Confirmed);
        Mail::assertSent(ShopMail::class, 1);
        $service->advance($order, OrderStatus::Ready);
        Mail::assertSent(ShopMail::class, 1);
        $service->advance($order, OrderStatus::Shipped);
        Mail::assertSent(ShopMail::class, 2);
        $service->advance($order, OrderStatus::Completed);
        Mail::assertSent(ShopMail::class, 2);

        $pickup = $this->order('fr', ['fulfilment' => 'pickup', 'pickup_store_id' => Store::first()->id]);
        $service->advance($pickup, OrderStatus::Confirmed);
        Mail::fake();
        $service->advance($pickup, OrderStatus::Ready);
        Mail::assertSent(ShopMail::class, fn (ShopMail $mail) => str_contains($mail->render(), Store::first()->name));
    }

    public function test_custom_request_price_reaches_the_customer(): void
    {
        $custom = $this->custom();
        $custom->quote(50000, 10000, 'Two weeks');
        Mail::assertSent(ShopMail::class, fn (ShopMail $mail) => $mail->hasTo('amal@boutique.test') && str_contains($mail->render(), 'TND 50.000')
            && str_contains($mail->render(), 'Two weeks') && str_contains($mail->render(), '/en/for-you/demande/'));
        $this->post("/en/for-you/demande/{$custom->token}", ['answer' => 'accept', 'price' => 50000, 'deposit' => 10000]);
        Mail::assertSent(ShopMail::class, fn (ShopMail $mail) => $mail->hasTo('admin@boutique.test') && str_contains($mail->title, 'FY-00001'));
    }

    public function test_no_mail_without_address_or_mail_server(): void
    {
        $this->order('fr', ['email' => '']);
        Mail::assertSent(ShopMail::class, 1);
        $this->get('/fr/panier');
        config(['mail.default' => 'log']);
        $this->order();
        Mail::assertSent(ShopMail::class, 1);
    }

    public function test_a_stranger_cannot_flood_an_address(): void
    {
        $order = $this->order();
        Mail::fake();
        for ($i = 0; $i < 10; $i++) {
            app(ShopMailer::class)->order($order);
        }
        Mail::assertSent(ShopMail::class, 4);
    }

    public function test_a_mail_failure_does_not_block_the_order(): void
    {
        Mail::shouldReceive('to')->andThrow(new RuntimeException('panne'));
        $this->assertSame(OrderStatus::New, $this->order()->status);
    }

    public function test_admin_tests_the_mail_settings(): void
    {
        $this->actingAs($this->admin);
        config(['mail.default' => 'log']);
        Livewire::test(ShopSettings::class)->callAction('testMail')->assertNotified('La messagerie n’est pas réglée');
        config(['mail.default' => 'array']);
        Livewire::test(ShopSettings::class)->callAction('testMail')->assertNotified('E-mail de test envoyé');
    }
}
