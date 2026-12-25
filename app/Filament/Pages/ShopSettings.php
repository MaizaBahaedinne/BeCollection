<?php

namespace App\Filament\Pages;

use App\Enums\Role;
use App\Filament\Support\PriceInput;
use App\Models\Setting;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Actions;
use Filament\Schemas\Components\EmbeddedSchema;
use Filament\Schemas\Components\Form;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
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

    public function mount(): void
    {
        $this->form->fill(['shipping_fee' => (int) Setting::get('shipping_fee', '0')]);
    }

    public function form(Schema $schema): Schema
    {
        return $schema->statePath('data')->components([
            PriceInput::make('shipping_fee')->label('Frais de livraison')->helperText('Ajoutés à chaque commande livrée. Le retrait en magasin reste gratuit.')->required(),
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

    public function save(): void
    {
        foreach ($this->form->getState() as $key => $value) {
            Setting::put($key, (string) $value);
        }
        Notification::make()->success()->title('Réglages enregistrés')->send();
    }
}
