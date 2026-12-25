<?php

namespace Tests\Feature;

use App\Enums\CustomStatus;
use App\Enums\Role;
use App\Filament\Resources\CustomRequests\Pages\ViewCustomRequest;
use App\Filament\Resources\Mockups\Pages\ManageMockups;
use App\Filament\Resources\Motifs\Pages\ManageMotifs;
use App\Models\Color;
use App\Models\CustomRequest;
use App\Models\Mockup;
use App\Models\Motif;
use App\Models\User;
use Database\Seeders\DemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Storage;
use Illuminate\Testing\TestResponse;
use Livewire\Livewire;
use Tests\TestCase;

class ForYouTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        Storage::fake('public');
        $this->seed(DemoSeeder::class);
        Mockup::where('slug', 'hoodie')->update(['is_active' => true]);
    }

    private function text(array $extra = []): array
    {
        return [...['type' => 'text', 'side' => 'back', 'x' => 500, 'y' => 300, 'size' => 180, 'angle' => 10, 'text' => 'TUNIS', 'font' => 'affiche', 'color' => '#ffffff'], ...$extra];
    }

    private function submit(array $layers, array $extra = [], string $slug = 'hoodie'): TestResponse
    {
        return $this->post("/fr/for-you/$slug", [...['color_id' => Color::first()->id, 'size' => 'M', 'design' => json_encode($layers), 'quantity' => 2, 'customer_name' => 'Test', 'phone' => '+216 20 123 456'], ...$extra], ['Accept' => 'application/json']);
    }

    private function send(array $layers = [], array $extra = []): CustomRequest
    {
        $response = $this->submit($layers ?: [$this->text()], $extra)->assertOk();
        $custom = CustomRequest::latest('id')->firstOrFail();
        $response->assertJson(['url' => url("/fr/for-you/demande/{$custom->token}")]);

        return $custom;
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
            foreach (['', '/hoodie', "/demande/{$custom->token}"] as $path) {
                $this->get("/$locale/for-you$path")->assertOk()->assertDontSee('site.foryou');
            }
            $this->assertSame(array_keys(Arr::dot(__('site.foryou', [], 'fr'))), array_keys(Arr::dot(__('site.foryou', [], $locale))));
        }
        $this->get('/fr')->assertSee('/fr/for-you');
        $this->get('/fr/for-you/pull')->assertNotFound();
        $this->submit([$this->text()], [], 'pull')->assertNotFound();
        Mockup::query()->update(['is_active' => true]);
        foreach (Mockup::pluck('slug') as $slug) {
            $this->get("/fr/for-you/$slug")->assertOk();
        }
        $this->get('/fr/for-you/demande/autre')->assertNotFound();
    }

    public function test_bad_designs_are_refused(): void
    {
        $this->submit([])->assertJsonValidationErrors('design');
        $this->submit([$this->text()], ['color_id' => 999])->assertJsonValidationErrors('color_id');
        $this->submit([$this->text()], ['size' => 'XXXL'])->assertJsonValidationErrors('size');
        $this->submit([$this->text(['color' => 'red;x'])])->assertJsonValidationErrors('design.0.color');
        $this->submit([$this->text(['side' => 'sleeve'])])->assertJsonValidationErrors('design.0.side');
        $this->submit([['type' => 'shape', 'shape' => 'other'] + $this->text()])->assertJsonValidationErrors('design.0.shape');
        $image = ['type' => 'image', 'side' => 'front', 'x' => 1, 'y' => 1, 'size' => 300, 'angle' => 0, 'ratio' => 1, 'file' => 0];
        $this->submit([$image])->assertJsonValidationErrors('design.0.file');
        $this->submit([$image], ['images' => [UploadedFile::fake()->create('a.svg', 5, 'image/svg+xml')], 'rights' => 1])->assertJsonValidationErrors('images.0');
        $this->submit([$image], ['images' => [UploadedFile::fake()->image('a.png')]])->assertJsonValidationErrors('rights');
        $this->assertSame(0, CustomRequest::count());
        $this->assertSame([], Storage::disk('local')->allFiles());
    }

    public function test_customer_image_is_private(): void
    {
        $image = ['type' => 'image', 'side' => 'front', 'x' => 500, 'y' => 200, 'size' => 300, 'angle' => 0, 'ratio' => 1.5, 'file' => 0, 'src' => 'https://exemple.test/x'];
        $custom = $this->send([$image, $this->text(['text' => '<b>'])], ['images' => [UploadedFile::fake()->image('moi.png', 50, 50)], 'rights' => 1]);
        $path = $custom->images[0];
        Storage::disk('local')->assertExists($path);
        $this->assertSame([], Storage::disk('public')->allFiles());
        $this->assertArrayNotHasKey('src', $custom->design[0]);
        $url = "/fr/for-you/demande/{$custom->token}";
        $this->get($url)->assertOk()->assertDontSee('<b>"', false);
        $this->get("$url/image/0")->assertOk()->assertHeader('X-Content-Type-Options', 'nosniff');
        $this->get("$url/image/1")->assertNotFound();
        $this->get('/fr/for-you/demande/autre/image/0')->assertNotFound();
        $this->get("/storage/$path")->assertForbidden();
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
        $custom = $this->send([['type' => 'motif', 'motif' => $motif->id, 'side' => 'front', 'x' => 500, 'y' => 200, 'size' => 300, 'angle' => 0, 'ratio' => 1]]);
        $motif->delete();
        $this->get("/fr/for-you/demande/{$custom->token}")->assertSee('lion.png');

        $this->login(Role::Admin);
        $this->get('/admin/for-you')->assertOk()->assertSee($custom->number);
        $this->get("/admin/for-you/{$custom->id}")->assertOk()->assertSee('motif Lion');
        Livewire::test(ManageMotifs::class)->assertOk();
        $this->login(Role::Seller);
        $this->get('/admin/for-you')->assertForbidden();
        $this->get('/admin/maquettes')->assertForbidden();
        $this->get("/admin/for-you/{$custom->id}")->assertForbidden();
    }

    public function test_admin_opens_drawn_and_photo_mockups(): void
    {
        $this->login(Role::Admin);
        $this->get('/fr/for-you/pull')->assertOk();
        Livewire::test(ManageMockups::class)
            ->call('updateTableColumnState', 'is_active', (string) Mockup::where('slug', 'pull')->value('id'), true)
            ->callAction('create', [
                'name' => ['fr' => 'Veste photo'], 'shape' => null, 'front_path' => UploadedFile::fake()->image('veste.png', 400, 440),
                'zone' => ['left' => 25, 'top' => 30, 'width' => 50, 'height' => 40], 'sizes' => ['M'], 'is_active' => true,
            ])->assertHasNoActionErrors();
        $photo = Mockup::where('slug', 'veste-photo')->firstOrFail();
        $this->assertSame([25, 30, 50, 40], $photo->zoneFor('front'));
        auth()->logout();
        $this->get('/fr/for-you')->assertSee('Pull')->assertSee('Veste photo')->assertDontSee('Tote bag');
        $this->submit([$this->text(['side' => 'front'])], ['color_id' => null], 'veste-photo')->assertOk();
        $this->submit([$this->text(['side' => 'back'])], ['color_id' => null], 'veste-photo')->assertJsonValidationErrors('design.0.side');
    }
}
