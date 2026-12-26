<?php

namespace App\Filament\Pages;

use App\Enums\Role;
use App\Filament\Support\PriceInput;
use App\Http\Controllers\Site\PageController;
use App\Models\Setting;
use App\Services\ShopMailer;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Actions;
use Filament\Schemas\Components\EmbeddedSchema;
use Filament\Schemas\Components\Form;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\HtmlString;
use Illuminate\Support\Str;
use Throwable;
use UnitEnum;

class ShopSettings extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCog6Tooth;

    protected static string|UnitEnum|null $navigationGroup = 'Administration';

    protected static ?int $navigationSort = 2;

    protected static ?string $title = 'Réglages';

    protected static ?string $slug = 'reglages';

    /** @var array<string, mixed>|null */
    public ?array $data = [];

    public static function canAccess(): bool
    {
        return auth()->user()?->role === Role::Admin;
    }

    private const TEXTS = ['company_name', 'tax_id', 'company_address', 'contact_phone', 'contact_email', 'delivery_min', 'delivery_max', 'instagram', 'facebook', 'tiktok', 'meta_pixel_id', 'ga4_id', 'google_verification', 'meta_verification'];

    public function mount(): void
    {
        $this->form->fill([
            'shipping_fee' => (int) Setting::get('shipping_fee', '0'),
            'legal_published' => Setting::get('legal_published') === '1',
            ...collect(self::TEXTS)->mapWithKeys(fn (string $key) => [$key => Setting::get($key)])->all(),
        ]);
    }

    public function form(Schema $schema): Schema
    {
        $legal = fn (string $name, string $label) => TextInput::make($name)->label($label)->maxLength(255)->required(fn (Get $get) => (bool) $get('legal_published'));
        // On peut coller la balise entière donnée par Google ou Meta : seul le code est gardé.
        $code = fn (string $name, string $label) => TextInput::make($name)->label($label)->maxLength(500)
            ->dehydrateStateUsing(fn (?string $state) => preg_match('/content=["\']([^"\']+)/', (string) $state, $m) ? $m[1] : trim((string) $state));

        return $schema->statePath('data')->components([
            Section::make('Livraison')->columns(2)->schema([
                PriceInput::make('shipping_fee')->label('Frais de livraison')->helperText('Ajoutés à chaque commande livrée. 0 : la livraison est gratuite. Le retrait en magasin reste gratuit.')->required()->columnSpanFull(),
                $legal('delivery_min', 'Délai minimum')->suffix('jours ouvrables')->integer()->minValue(1)->maxValue(60)->requiredWith('delivery_max'),
                $legal('delivery_max', 'Délai maximum')->suffix('jours ouvrables')->integer()->minValue(1)->maxValue(60)->gte('delivery_min')->requiredWith('delivery_min'),
            ]),
            Section::make('Entreprise et pages légales')->columns(2)->description('La loi tunisienne demande d’afficher l’identité, l’adresse et le téléphone du vendeur.')->schema([
                $legal('company_name', 'Nom légal de l’entreprise'),
                $legal('tax_id', 'Matricule fiscal'),
                $legal('company_address', 'Adresse du siège')->columnSpanFull(),
                $legal('contact_phone', 'Téléphone du service client')->tel(),
                $legal('contact_email', 'E-mail du service client')->email(),
                Toggle::make('legal_published')->label('Publier les pages légales')->live()->columnSpanFull()
                    ->helperText(new HtmlString('Relisez-les avant : '.collect(PageController::LEGAL)->map(fn (string $page) => '<a style="text-decoration:underline" target="_blank" href="'.e(route('page', ['locale' => 'fr', 'page' => $page])).'">'.e(__("pages.$page.title", [], 'fr')).'</a>')->join(', '))),
            ]),
            Section::make('Réseaux sociaux')->columns(3)->schema([
                TextInput::make('instagram')->label('Instagram')->url()->maxLength(255)->placeholder('https://'),
                TextInput::make('facebook')->label('Facebook')->url()->maxLength(255)->placeholder('https://'),
                TextInput::make('tiktok')->label('TikTok')->url()->maxLength(255)->placeholder('https://'),
            ]),
            Section::make('Mesure et Google')->columns(2)->description('Rien n’est chargé sans l’accord du visiteur.')->schema([
                TextInput::make('meta_pixel_id')->label('Meta Pixel')->helperText('Uniquement les chiffres.')->regex('/^\d{8,20}$/'),
                TextInput::make('ga4_id')->label('Google Analytics 4')->placeholder('G-XXXXXXXXXX')->regex('/^G-[A-Z0-9]{4,20}$/'),
                $code('google_verification', 'Code Search Console')->helperText('Méthode « Balise HTML ». Collez la balise ou le code.'),
                $code('meta_verification', 'Vérification du domaine Meta')->helperText('Collez la balise ou le code.'),
            ]),
        ]);
    }

    public function content(Schema $schema): Schema
    {
        return $schema->components([
            Form::make([EmbeddedSchema::make('form')])
                ->id('form')
                ->livewireSubmitHandler('save')
                ->footer([Actions::make([Action::make('save')->label('Enregistrer')->submit('save')])]),
        ]);
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('testMail')->label('Tester les e-mails')->color('gray')->action(function () {
                $email = auth()->user()->email;
                if (! ShopMailer::ready()) {
                    Notification::make()->danger()->persistent()->title('La messagerie n’est pas réglée')->body('Remplissez les lignes MAIL_ du fichier .env sur le serveur.')->send();

                    return;
                }
                try {
                    Mail::raw('Les e-mails du site Be Collection fonctionnent.', fn ($message) => $message->to($email)->subject('Test des e-mails'));
                    Notification::make()->success()->title('E-mail de test envoyé')->body('Regardez la boîte '.e($email).', et aussi le dossier des indésirables.')->send();
                } catch (Throwable $e) {
                    report($e);
                    Notification::make()->danger()->persistent()->title('L’envoi a échoué')->body(e(Str::limit($e->getMessage(), 300)))->send();
                }
            }),
        ];
    }

    public function save(): void
    {
        foreach ($this->form->getState() as $key => $value) {
            Setting::put($key, $value === true ? '1' : (string) $value);
        }
        Notification::make()->success()->title('Réglages enregistrés')->send();
    }
}
