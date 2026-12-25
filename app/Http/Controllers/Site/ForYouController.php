<?php

namespace App\Http\Controllers\Site;

use App\Enums\CustomStatus;
use App\Http\Controllers\Controller;
use App\Models\CustomRequest;
use App\Models\Motif;
use App\Models\Product;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ForYouController extends Controller
{
    public const FONTS = ['bloc', 'affiche', 'plume'];

    public function index(): View
    {
        return view('site.for-you.index', ['products' => Product::customizable()->with(['images', 'category'])->latest('id')->get()]);
    }

    public function create(string $slug): View
    {
        return view('site.for-you.create', [
            'product' => $this->product($slug),
            'motifs' => Motif::where('is_active', true)->orderBy('position')->orderBy('id')->get(),
        ]);
    }

    public function store(Request $request, string $slug): RedirectResponse
    {
        $product = $this->product($slug);
        $request->merge(['phone' => preg_replace('/^(00216|216)(?=\d{8}$)/', '', preg_replace('/\D/', '', (string) $request->input('phone')))]);

        $data = $request->validate([
            'variant_id' => ['required', Rule::in($product->variants->modelKeys())],
            'side' => ['required', Rule::in($product->custom_shape->hasBack() ? ['front', 'back'] : ['front'])],
            'text' => 'nullable|required_without_all:motif_id,image|string|max:30',
            'font' => ['required', Rule::in(self::FONTS)],
            'text_color' => 'required|regex:/^#[0-9a-fA-F]{6}$/',
            'motif_id' => ['nullable', Rule::exists('motifs', 'id')->where('is_active', true)],
            'image' => 'nullable|file|image|mimes:jpg,jpeg,png,webp|max:10240|dimensions:max_width=12000,max_height=12000',
            'rights' => 'exclude_without:image|accepted',
            'x' => 'required|integer|between:0,100',
            'y' => 'required|integer|between:0,100',
            'width' => 'required|integer|between:20,100',
            'quantity' => 'required|integer|between:1,500',
            'customer_name' => 'required|string|max:255',
            'phone' => ['required', 'regex:/^[2-9]\d{7}$/'],
            'email' => 'nullable|email|max:255',
            'city' => 'nullable|string|max:255',
            'note' => 'nullable|string|max:1000',
        ], [
            'text.required_without_all' => __('site.foryou.errors.empty'),
            'variant_id.*' => __('site.choose'),
            'image.*' => __('site.foryou.errors.image'),
            'image' => __('site.foryou.errors.image'),
            'rights.accepted' => __('site.foryou.errors.rights'),
            'required' => __('site.errors.required'),
            'phone.regex' => __('site.errors.phone'),
            '*' => __('site.errors.invalid'),
        ]);

        $variant = $product->variants->find($data['variant_id']);
        $image = $request->file('image');
        $motif = $image ? null : Motif::find($data['motif_id'] ?? null);

        // Dossier privé : seul le lien secret de la demande donne accès à la photo du client.
        $path = $image?->store('for-you', 'local');
        abort_if($path === false, 500);

        $custom = DB::transaction(function () use ($data, $product, $variant, $motif, $path) {
            $custom = CustomRequest::create([
                'token' => Str::random(40),
                'status' => CustomStatus::New,
                'product_variant_id' => $variant->id,
                'product_name' => $product->t('name'),
                'shape' => $product->custom_shape,
                'color' => $variant->color?->t('name'),
                'color_hex' => $variant->color?->hex,
                'size' => $variant->size,
                'quantity' => $data['quantity'],
                'design' => [
                    'side' => $data['side'], 'text' => $data['text'] ?? null, 'font' => $data['font'], 'color' => $data['text_color'],
                    'x' => (int) $data['x'], 'y' => (int) $data['y'], 'width' => (int) $data['width'],
                ],
                'motif_name' => $motif?->t('name'),
                'motif_path' => $motif?->path,
                'image_path' => $path,
                'customer_name' => $data['customer_name'],
                'phone' => $data['phone'],
                'email' => $data['email'] ?? null,
                'city' => $data['city'] ?? null,
                'note' => $data['note'] ?? null,
                'locale' => app()->getLocale(),
            ]);
            $custom->update(['number' => sprintf('FY-%05d', $custom->id)]);

            return $custom;
        });

        return redirect()->route('for-you.request', ['token' => $custom->token]);
    }

    public function show(string $token): View
    {
        return view('site.for-you.request', ['custom' => CustomRequest::where('token', $token)->firstOrFail()]);
    }

    public function answer(Request $request, string $token): RedirectResponse
    {
        $custom = CustomRequest::where('token', $token)->firstOrFail();
        $data = $request->validate(['answer' => 'required|in:accept,refuse', 'price' => 'required|integer', 'deposit' => 'required|integer']);
        $back = redirect()->route('for-you.request', ['token' => $token]);

        return $custom->answer($data['answer'] === 'accept', (int) $data['price'], (int) $data['deposit'])
            ? $back
            : $back->withErrors(['answer' => __('site.foryou.errors.changed')]);
    }

    public function image(string $token): StreamedResponse
    {
        $path = CustomRequest::where('token', $token)->whereNotNull('image_path')->firstOrFail()->image_path;
        abort_unless(Storage::disk('local')->exists($path), 404);

        return Storage::disk('local')->response($path, null, ['X-Content-Type-Options' => 'nosniff', 'Cache-Control' => 'private, max-age=3600']);
    }

    private function product(string $slug): Product
    {
        return Product::customizable()
            ->with(['category', 'variants' => fn ($q) => $q->where('is_active', true)->orderBy('id'), 'variants.color'])
            ->where('slug', $slug)->firstOrFail();
    }
}
