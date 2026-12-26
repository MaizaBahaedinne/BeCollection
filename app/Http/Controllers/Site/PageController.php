<?php

namespace App\Http\Controllers\Site;

use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Mockup;
use App\Models\Product;
use App\Models\Store;
use App\Services\Promotions;
use App\Services\Site;
use App\Support\Money;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;

class PageController extends Controller
{
    public const LEGAL = ['conditions-de-vente', 'livraison-retours', 'confidentialite'];

    /** Pages légales : visibles des administrateurs avant leur publication. */
    public function legal(Request $request, string $page): View
    {
        $published = $this->site()->legalPublished();
        abort_unless($published || $request->user()?->role === Role::Admin, 404);

        $facts = collect(Site::LEGAL_FIELDS)->mapWithKeys(fn (string $key) => [$key => $this->site()->get($key) ?? '[à compléter]'])->all();
        foreach (['contact_phone', 'contact_email', 'tax_id'] as $key) {
            // Garde les chiffres dans l'ordre au milieu d'un texte arabe, et sur une seule ligne.
            $facts[$key] = "\u{2066}".str_replace(' ', "\u{A0}", $facts[$key])."\u{2069}";
        }
        $facts['delivery_delay'] = $this->site()->get('delivery_max') ? $this->site()->deliveryDelay() : '[à compléter]';
        $facts['fee'] = Money::format($this->site()->shippingFee());

        return view('site.pages.legal', [
            'page' => $page,
            'title' => __("pages.$page.title"),
            'sections' => __("pages.$page.sections", $facts),
            'published' => $published,
        ]);
    }

    public function faq(): View
    {
        return view('site.pages.faq', ['questions' => $this->questions()]);
    }

    public function sitemap(): Response
    {
        $pages = [['home', []], ['catalog', []], ['stores', []], ['faq', []]];
        foreach (['femme', 'homme', 'enfant'] as $department) {
            if (Product::published()->whereJsonContains('audiences', $department)->exists()) {
                $pages[] = ['department', ['department' => $department]];
            }
        }
        if (Product::published()->whereHas('category', fn ($q) => $q->where('is_accessory', true))->exists()) {
            $pages[] = ['department', ['department' => 'accessoires']];
        }
        if (app(Promotions::class)->any()) {
            $pages[] = ['promotions', []];
        }
        foreach (Category::where('is_active', true)->whereHas('products', fn ($q) => $q->published())->pluck('slug') as $slug) {
            $pages[] = ['category', ['slug' => $slug]];
        }
        foreach (Product::published()->get(['slug', 'updated_at']) as $product) {
            $pages[] = ['product', ['slug' => $product->slug], $product->updated_at?->toAtomString()];
        }
        $mockups = Mockup::where('is_active', true)->pluck('slug');
        if ($mockups->isNotEmpty()) {
            $pages[] = ['for-you', []];
        }
        foreach ($mockups as $slug) {
            $pages[] = ['for-you.create', ['slug' => $slug]];
        }
        if ($this->site()->legalPublished()) {
            foreach (self::LEGAL as $page) {
                $pages[] = ['page', ['page' => $page]];
            }
        }

        return response()->view('site.pages.sitemap', ['pages' => $pages])->header('Content-Type', 'application/xml');
    }

    /** Résumé en texte simple pour les assistants d'IA. */
    public function llms(): Response
    {
        app()->setLocale('fr');
        url()->defaults(['locale' => 'fr']);
        $lines = ['# Be Collection', '', '> '.__('site.meta'), '', '## Pages', ''];
        foreach (['catalog' => __('site.all_items'), 'stores' => __('site.stores'), 'faq' => __('pages.faq.title')] as $route => $name) {
            $lines[] = "- [$name](".route($route).')';
        }
        if (Mockup::where('is_active', true)->exists()) {
            $lines[] = '- [For You : articles personnalisés]('.route('for-you').')';
        }
        array_push($lines, '', '## Questions fréquentes', '');
        foreach ($this->questions() as [$question, $answer]) {
            array_push($lines, "### $question", '', $answer, '');
        }
        $lines[] = 'Le site existe en français, en arabe et en anglais.';

        return response(implode("\n", $lines)."\n")->header('Content-Type', 'text/plain; charset=utf-8');
    }

    /** Relu à chaque page : Laravel peut garder le contrôleur en mémoire. */
    private function site(): Site
    {
        return app(Site::class);
    }

    /** @return array<int, array{0: string, 1: string}> Seulement des réponses vraies aujourd'hui. */
    private function questions(): array
    {
        $stores = Store::where('is_active', true)->orderBy('position')->orderBy('name')->get();
        $pickup = $stores->where('pickup_enabled', true);
        $list = fn ($stores) => $stores->map(fn (Store $s) => collect([$s->name, $s->address, $s->city])->filter()->join(', '))->join(['fr' => ' ; ', 'ar' => '؛ ', 'en' => '; '][app()->getLocale()]);
        $fee = $this->site()->shippingFee();
        $legal = $this->site()->legalPublished();
        $q = fn (string $key, array $facts = []) => [__("pages.faq.$key.0"), __("pages.faq.$key.1", $facts)];

        return array_values(array_filter([
            $q('what'),
            $stores->isNotEmpty() ? $q('where', ['stores' => $list($stores)]) : null,
            $q('pay'),
            $fee ? $q('fee', ['fee' => Money::format($fee)]) : $q('fee_free'),
            $q('area'),
            $legal ? $q('delay', ['delay' => $this->site()->deliveryDelay()]) : null,
            $pickup->isNotEmpty() ? $q('pickup', ['stores' => $list($pickup)]) : null,
            $q('follow'),
            $q('account'),
            Mockup::where('is_active', true)->exists() ? $q('custom') : null,
            $legal ? $q('return') : null,
            $legal ? $q('return_custom') : null,
        ]));
    }
}
