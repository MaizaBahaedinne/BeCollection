<?php

namespace App\Http\Controllers\Site;

use App\Enums\CustomStatus;
use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Models\CustomRequest;
use App\Models\Mockup;
use App\Models\Motif;
use App\Services\CustomerAuth;
use App\Services\ShopMailer;
use App\Services\TeamNotifier;
use App\Support\Phone;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ForYouController extends Controller
{
    public function __construct(private CustomerAuth $auth, private TeamNotifier $team) {}

    public const FONTS = ['bloc', 'affiche', 'plume'];

    public const SHAPES = ['circle', 'square', 'triangle', 'star', 'heart', 'bolt', 'ring', 'bar'];

    public function index(): View
    {
        return view('site.for-you.index', ['mockups' => Mockup::where('is_active', true)->orderBy('position')->orderBy('id')->get()]);
    }

    public function create(Request $request, string $slug): View
    {
        $mockup = $this->mockup($request, $slug);

        return view('site.for-you.create', [
            'mockup' => $mockup,
            'customer' => $this->auth->user(),
            'colors' => $mockup->palette(),
            'motifs' => Motif::where('is_active', true)->orderBy('position')->orderBy('id')->get(),
        ]);
    }

    public function store(Request $request, string $slug): JsonResponse
    {
        $mockup = $this->mockup($request, $slug);
        $colors = $mockup->palette()->keyBy('id');
        $layers = json_decode((string) $request->input('design'), true);
        $request->merge([
            'phone' => Phone::normalize($request->input('phone')),
            'design' => is_array($layers) ? $layers : [],
        ]);

        $data = $request->validate([
            'color_id' => [$colors->isEmpty() ? 'nullable' : 'required', Rule::in($colors->keys())],
            'size' => [$mockup->sizes ? 'required' : 'nullable', Rule::in($mockup->sizes ?? [])],
            'images' => 'nullable|array|max:3',
            'images.*' => 'file|image|mimes:jpg,jpeg,png,webp|max:10240|dimensions:max_width=12000,max_height=12000',
            'rights' => 'exclude_without:images|accepted',
            'design' => 'required|array|list|max:15',
            'design.*.type' => 'required|in:text,image,motif,shape',
            'design.*.side' => ['required', Rule::in($mockup->sides())],
            'design.*.x' => 'required|integer|between:-500,1500',
            'design.*.y' => 'required|integer|between:-500,4000',
            'design.*.size' => 'required|integer|between:20,2000',
            'design.*.angle' => 'required|integer|between:-180,180',
            'design.*.ratio' => 'required_if:design.*.type,image,motif|numeric|between:0.02,50',
            'design.*.color' => 'required_if:design.*.type,text,shape|regex:/^#[0-9a-fA-F]{6}$/',
            'design.*.text' => 'required_if:design.*.type,text|string|max:40',
            'design.*.font' => ['required_if:design.*.type,text', Rule::in(self::FONTS)],
            'design.*.shape' => ['required_if:design.*.type,shape', Rule::in(self::SHAPES)],
            'design.*.motif' => ['required_if:design.*.type,motif', 'integer', Rule::exists('motifs', 'id')->where('is_active', true)],
            'design.*.file' => ['required_if:design.*.type,image', 'integer', 'min:0', 'max:'.(count($request->file('images', [])) - 1)],
            'quantity' => 'required|integer|between:1,500',
            'customer_name' => 'required|string|max:255',
            'phone' => ['required', Phone::RULE],
            'email' => 'nullable|email|max:255',
            'city' => 'nullable|string|max:255',
            'note' => 'nullable|string|max:1000',
        ], [
            'design.required' => __('site.foryou.errors.empty'),
            'images.*' => __('site.foryou.errors.image'),
            'rights.accepted' => __('site.foryou.errors.rights'),
            'required' => __('site.errors.required'),
            'phone.regex' => __('site.errors.phone'),
            '*' => __('site.errors.invalid'),
        ]);

        // Dossier privé : seul le lien secret de la demande donne accès aux photos du client.
        $images = array_map(function ($file) {
            $path = $file->store('for-you', 'local');
            abort_if($path === false, 500);

            return $path;
        }, array_values($request->file('images', [])));

        $color = $colors->get($data['color_id'] ?? null);
        $custom = DB::transaction(function () use ($data, $mockup, $color, $images) {
            $custom = CustomRequest::create([
                'token' => Str::random(40),
                'customer_id' => $this->auth->user()?->id,
                'status' => CustomStatus::New,
                'product_name' => $mockup->t('name'),
                'shape' => $mockup->shape,
                'front_path' => $mockup->front_path,
                'back_path' => $mockup->back_path,
                'zone' => $mockup->zone,
                'color' => $color?->t('name'),
                'color_hex' => $color?->hex,
                'size' => $data['size'] ?? null,
                'quantity' => $data['quantity'],
                'design' => $this->clean($data['design']),
                'images' => $images,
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

        $this->team->custom($custom, 'Nouvelle demande');
        app(ShopMailer::class)->custom($custom);

        session()->flash('track', [['generate_lead', []]]);

        return response()->json(['url' => route('for-you.request', ['token' => $custom->token])]);
    }

    /** Ne garde que les champs utiles et copie le motif : la demande ne change pas s'il est supprimé. */
    private function clean(array $layers): array
    {
        $motifs = Motif::findMany(array_column($layers, 'motif'))->keyBy('id');

        return array_map(function (array $layer) use ($motifs) {
            $common = ['type' => $layer['type'], 'side' => $layer['side'], ...array_map(intval(...), Arr::only($layer, ['x', 'y', 'size', 'angle']))];

            return $common + match ($layer['type']) {
                'text' => Arr::only($layer, ['text', 'font', 'color']),
                'shape' => Arr::only($layer, ['shape', 'color']),
                'image' => ['file' => (int) $layer['file'], 'ratio' => (float) $layer['ratio']],
                'motif' => ['path' => $motifs[$layer['motif']]->path, 'name' => $motifs[$layer['motif']]->t('name', 'fr'), 'ratio' => (float) $layer['ratio']],
            };
        }, $layers);
    }

    public function show(string $token): View
    {
        $custom = CustomRequest::where('token', $token)->firstOrFail();
        $this->auth->remember($custom);

        return view('site.for-you.request', ['custom' => $custom]);
    }

    public function answer(Request $request, string $token): RedirectResponse
    {
        $custom = CustomRequest::where('token', $token)->firstOrFail();
        $data = $request->validate(['answer' => 'required|in:accept,refuse', 'price' => 'required|integer', 'deposit' => 'required|integer']);
        $back = redirect()->route('for-you.request', ['token' => $token]);

        $accepts = $data['answer'] === 'accept';
        if (! $custom->answer($accepts, (int) $data['price'], (int) $data['deposit'])) {
            return $back->withErrors(['answer' => __('site.foryou.errors.changed')]);
        }
        $this->team->custom($custom, $accepts ? 'Prix accepté :' : 'Prix refusé :');

        return $back;
    }

    public function image(string $token, int $index): StreamedResponse
    {
        $path = CustomRequest::where('token', $token)->firstOrFail()->images[$index] ?? abort(404);
        abort_unless(Storage::disk('local')->exists($path), 404);

        return Storage::disk('local')->response($path, null, ['X-Content-Type-Options' => 'nosniff', 'Cache-Control' => 'private, max-age=3600']);
    }

    /** Une maquette fermée reste visible pour les administrateurs, qui la vérifient avant de l'ouvrir. */
    private function mockup(Request $request, string $slug): Mockup
    {
        $mockup = Mockup::where('slug', $slug)->firstOrFail();
        abort_unless($mockup->is_active || $request->user()?->role === Role::Admin, 404);

        return $mockup;
    }
}
