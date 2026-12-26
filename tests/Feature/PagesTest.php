<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Filament\Pages\ShopSettings;
use App\Models\Mockup;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\Setting;
use App\Models\User;
use App\Support\Money;
use Database\Seeders\DemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Arr;
use Livewire\Livewire;
use Tests\TestCase;

class PagesTest extends TestCase
{
    use RefreshDatabase;

    private const COMPANY = ['company_name' => 'Société Test', 'tax_id' => '0000000X', 'company_address' => 'Rue test, Sfax', 'contact_phone' => '20 000 000', 'contact_email' => 'test@example.com', 'delivery_min' => '2', 'delivery_max' => '4'];

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DemoSeeder::class);
    }

    private function settings(array $values): void
    {
        foreach ($values as $key => $value) {
            Setting::put($key, $value);
        }
    }

    /** @return array<int, array<string, mixed>> */
    private function graph(string $url): array
    {
        preg_match('~<script type="application/ld\+json">(.*?)</script>~s', $this->get($url)->assertOk()->getContent(), $m);

        return json_decode($m[1], true, flags: JSON_THROW_ON_ERROR)['@graph'];
    }

    public function test_texts_have_the_same_shape_in_every_language(): void
    {
        $keys = fn (string $l) => array_keys(Arr::dot(require lang_path("$l/pages.php")));
        $this->assertSame($keys('fr'), $keys('ar'));
        $this->assertSame($keys('fr'), $keys('en'));
    }

    public function test_sitemap_lists_only_public_pages(): void
    {
        Product::where('slug', 'hoodies-exemple')->update(['is_published' => false]);
        $response = $this->get('/sitemap.xml')->assertOk()->assertHeader('Content-Type', 'application/xml')
            ->assertSee('/ar/magasins')->assertDontSee('hoodies-exemple')->assertDontSee('/infos/')->assertDontSee('/panier');
        $xml = simplexml_load_string($response->getContent());
        $this->assertNotFalse($xml);
        foreach ($xml->url as $url) {
            $this->get((string) $url->loc)->assertOk();
        }

        $this->settings([...self::COMPANY, 'legal_published' => '1']);
        $this->get('/sitemap.xml')->assertSee('/fr/infos/confidentialite');
        $this->get('/llms.txt')->assertOk()->assertSee('Be Collection')->assertSee('/fr/questions')->assertDontSee('pages.');
    }

    public function test_product_has_price_and_share_data(): void
    {
        $product = collect($this->graph('/fr/article/hoodies-exemple'))->firstWhere('@type', 'Product');
        $this->assertSame('TND', $product['offers']['priceCurrency']);
        $this->assertSame('https://schema.org/InStock', $product['offers']['availability']);
        $this->assertArrayNotHasKey('hasMerchantReturnPolicy', $product['offers']);
        $this->get('/fr/article/hoodies-exemple')->assertSee('property="og:image" content="http', false);
        $this->assertContains('Organization', array_column($this->graph('/fr'), '@type'));
        $this->assertContains('ClothingStore', array_column($this->graph('/fr/magasins'), '@type'));
        $this->get('/fr/panier')->assertDontSee('og:title');
    }

    public function test_faq_follows_the_settings(): void
    {
        $this->settings(['shipping_fee' => '7000']);
        foreach (['fr', 'ar', 'en'] as $locale) {
            $this->get("/$locale/questions")->assertOk()->assertSee(Money::format(7000))->assertDontSee('pages.faq')->assertDontSee(':stores');
        }
        Mockup::query()->update(['is_active' => false]);
        $names = fn () => array_column($this->graph('/fr/questions')[0]['mainEntity'], 'name');
        $this->assertNotContains(__('pages.faq.custom.0', [], 'fr'), $names());
        $this->assertNotContains(__('pages.faq.return.0', [], 'fr'), $names());
    }

    public function test_legal_pages_wait_for_the_company_details(): void
    {
        $this->settings(['legal_published' => '1', 'company_name' => 'Société Test']);
        $this->get('/fr/infos/conditions-de-vente')->assertNotFound();
        $this->get('/fr')->assertDontSee('/infos/');
        $this->actingAs(User::factory()->create(['role' => Role::Admin]))->get('/fr/infos/conditions-de-vente')->assertOk()->assertSee('[à compléter]')->assertSee('noindex');
        auth()->logout();

        $this->settings(self::COMPANY);
        foreach (['fr', 'ar', 'en'] as $locale) {
            foreach (['conditions-de-vente', 'livraison-retours', 'confidentialite'] as $page) {
                $content = $this->get("/$locale/infos/$page")->assertOk()->assertSee('test@example.com')->assertDontSee('[à compléter]')->getContent();
                $this->assertDoesNotMatchRegularExpression('/:(company|tax|contact|delivery|fee)/', $content);
            }
        }
        $this->get('/ar/infos/livraison-retours')->assertSee('من 2 إلى 4')->assertDontSee('jours');
        $this->get('/fr/infos/autre')->assertNotFound();
    }

    public function test_tracking_is_absent_without_an_id_and_never_shows_secret_links(): void
    {
        $this->get('/fr')->assertDontSee('id="consent"', false)->assertDontSee('tracking.js');

        $this->settings(['ga4_id' => 'G-TEST1234', 'meta_pixel_id' => '1234567890']);
        $this->get('/fr')->assertSee('id="consent"', false)->assertDontSee('googletagmanager')->assertDontSee('connect.facebook');
        $this->get('/fr/article/hoodies-exemple')->assertSee('view_item');

        $this->post('/fr/panier', ['variant_id' => ProductVariant::first()->id, 'quantity' => 1]);
        $this->get('/fr/panier')->assertSee('add_to_cart');
        $this->get('/fr/panier')->assertDontSee('add_to_cart');
        $this->get('/fr/commande')->assertSee('begin_checkout');

        $url = $this->post('/fr/commande', ['fulfilment' => 'delivery', 'customer_name' => 'Nom Secret', 'phone' => '20123456', 'governorate' => 'Tunis', 'city' => 'Tunis', 'address' => 'Rue test'])->headers->get('Location');
        $content = $this->get($url)->assertOk()->assertSee('<meta name="referrer" content="origin">', false)->getContent();
        preg_match('~id="tracking">(.*?)</script>~s', $content, $m);
        $config = json_decode($m[1], true, flags: JSON_THROW_ON_ERROR);
        $this->assertTrue($config['private']);
        $this->assertSame('purchase', $config['events'][0][0]);
        $this->assertStringNotContainsString(basename($url), $m[1]);
        $this->assertStringNotContainsString('Secret', $m[1]);
        $this->get($url)->assertDontSee('"purchase"', false);
    }

    public function test_admin_saves_settings(): void
    {
        $this->actingAs(User::factory()->create(['role' => Role::Admin]));
        Livewire::test(ShopSettings::class)
            ->fillForm(['legal_published' => true, 'company_name' => ''])->call('save')->assertHasFormErrors(['company_name'])
            ->fillForm(['legal_published' => false, 'ga4_id' => 'abc', 'delivery_min' => 5, 'delivery_max' => 2])->call('save')->assertHasFormErrors(['ga4_id', 'delivery_max'])
            ->fillForm([...self::COMPANY, 'legal_published' => true, 'ga4_id' => 'G-TEST1234', 'google_verification' => '<meta name="google-site-verification" content="abc_123" />'])
            ->call('save')->assertHasNoFormErrors();
        $this->assertSame('1', Setting::get('legal_published'));
        $this->assertSame('abc_123', Setting::get('google_verification'));
        $this->get('/fr')->assertSee('content="abc_123"', false)->assertSee('/fr/infos/confidentialite');
    }

    public function test_missing_page_is_in_the_visitor_language(): void
    {
        $this->get('/en/nothing-here')->assertNotFound()->assertSee('Page not found');
    }
}
