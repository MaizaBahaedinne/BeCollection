<?php

namespace Tests\Feature;

use App\Enums\CustomShape;
use App\Enums\CustomStatus;
use App\Enums\Role;
use App\Filament\Resources\CustomRequests\Pages\ViewCustomRequest;
use App\Filament\Resources\Motifs\Pages\ManageMotifs;
use App\Models\CustomRequest;
use App\Models\Motif;
use App\Models\Product;
use App\Models\User;
use Database\Seeders\DemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class ForYouTest extends TestCase
{
    use RefreshDatabase;

    private Product $product;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        Storage::fake('public');
        $this->seed(DemoSeeder::class);
        $this->product = Product::where('slug', 'hoodies-exemple')->firstOrFail();
        $this->product->update(['custom_shape' => CustomShape::Hoodie]);
    }

    private function input(array $extra = []): array
    {
        return [...['variant_id' => $this->product->variants()->first()->id, 'side' => 'back', 'text' => 'TUNIS', 'font' => 'affiche', 'text_color' => '#ffffff', 'x' => 40, 'y' => 60, 'width' => 80, 'quantity' => 2, 'customer_name' => 'Test', 'phone' => '+216 20 123 456'], ...$extra];
    }

    private function send(array $extra = []): CustomRequest
    {
        $this->post('/fr/for-you/hoodies-exemple', $this->input($extra))->assertSessionHasNoErrors()->assertRedirect();

        return CustomRequest::latest('id')->firstOrFail();
    }

    private function login(Role $role): void
    {
        $user = User::factory()->create();
        $user->forceFill(['role' => $role])->save();
        $this->actingAs($user);
    }

    public function test_pages_open_in_three_languages(): void
    {
        $custom = $this->send();
        foreach (['fr', 'ar', 'en'] as $locale) {
            foreach (['', '/hoodies-exemple', "/demande/{$custom->token}"] as $path) {
                $this->get("/$locale/for-you$path")->assertOk()->assertDontSee('site.foryou');
            }
            $this->assertSame(array_keys(Arr::dot(__('site.foryou', [], 'fr'))), array_keys(Arr::dot(__('site.foryou', [], $locale))));
        }
        $this->get('/fr/for-you/casquettes-exemple')->assertNotFound();
        $this->get('/fr/for-you/demande/autre')->assertNotFound();
    }

    public function test_bad_designs_are_refused(): void
    {
        $url = '/fr/for-you/hoodies-exemple';
        $this->post($url, $this->input(['text' => '']))->assertSessionHasErrors('text');
        $this->post($url, $this->input(['variant_id' => 999]))->assertSessionHasErrors('variant_id');
        $this->post($url, $this->input(['text_color' => 'red;x']))->assertSessionHasErrors('text_color');
        $this->post($url, $this->input(['image' => UploadedFile::fake()->create('a.svg', 5, 'image/svg+xml'), 'rights' => 1]))->assertSessionHasErrors('image');
        $this->post($url, $this->input(['image' => UploadedFile::fake()->image('a.png')]))->assertSessionHasErrors('rights');
        $this->assertSame(0, CustomRequest::count());
        $this->assertSame([], Storage::disk('local')->allFiles());
    }

    public function test_customer_image_is_private(): void
    {
        $custom = $this->send(['text' => '', 'image' => UploadedFile::fake()->image('moi.png', 50, 50), 'rights' => 1]);
        Storage::disk('local')->assertExists($custom->image_path);
        $this->assertSame([], Storage::disk('public')->allFiles());
        $this->get("/fr/for-you/demande/{$custom->token}/image")->assertOk()->assertHeader('X-Content-Type-Options', 'nosniff');
        $this->get('/fr/for-you/demande/autre/image')->assertNotFound();
        $this->get("/storage/{$custom->image_path}")->assertForbidden();
    }

    public function test_quote_is_accepted_then_made_after_deposit(): void
    {
        $custom = $this->send();
        $this->assertSame(['FY-'.sprintf('%05d', $custom->id), '20123456'], [$custom->number, $custom->phone]);
        $url = "/fr/for-you/demande/{$custom->token}";
        $this->post($url, ['answer' => 'accept', 'price' => 0, 'deposit' => 0])->assertSessionHasErrors('answer');

        $this->login(Role::Admin);
        $page = Livewire::test(ViewCustomRequest::class, ['record' => $custom->id]);
        $page->callAction('quote', ['price' => 60, 'deposit' => 70])->assertHasActionErrors(['deposit']);
        Livewire::test(ViewCustomRequest::class, ['record' => $custom->id])->callAction('quote', ['price' => 60, 'deposit' => 20, 'reply' => 'Une semaine'])->assertHasNoActionErrors();
        $this->assertSame([CustomStatus::Quoted, 60000, 20000], [$custom->refresh()->status, $custom->price, $custom->deposit]);
        $this->get($url)->assertSee('60,000')->assertSee('Une semaine');

        $this->post($url, ['answer' => 'accept', 'price' => 50000, 'deposit' => 20000])->assertSessionHasErrors('answer');
        $this->post($url, ['answer' => 'accept', 'price' => 60000, 'deposit' => 20000])->assertSessionHasNoErrors();
        $this->assertSame(CustomStatus::Accepted, $custom->refresh()->status);

        $page = Livewire::test(ViewCustomRequest::class, ['record' => $custom->id])->assertActionHidden('quote');
        $page->callAction('making');
        $this->assertSame(CustomStatus::Accepted, $custom->refresh()->status);
        $page->callAction('deposit')->callAction('making');
        $this->assertSame(CustomStatus::Making, $custom->refresh()->status);
    }

    public function test_request_keeps_its_motif_and_only_admins_manage(): void
    {
        $motif = Motif::create(['name' => ['fr' => 'Lion'], 'path' => 'motifs/lion.png']);
        $custom = $this->send(['text' => '', 'motif_id' => $motif->id]);
        $motif->delete();
        $this->get("/fr/for-you/demande/{$custom->token}")->assertSee('motifs/lion.png');

        $this->login(Role::Admin);
        $this->get('/admin/for-you')->assertOk()->assertSee($custom->number);
        Livewire::test(ManageMotifs::class)->assertOk();
        $this->login(Role::Seller);
        $this->get('/admin/for-you')->assertForbidden();
        $this->get("/admin/for-you/{$custom->id}")->assertForbidden();
    }
}
