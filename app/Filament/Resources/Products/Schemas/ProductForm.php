<?php

namespace App\Filament\Resources\Products\Schemas;

use App\Enums\Audience;
use App\Enums\CustomShape;
use App\Filament\Support\PriceInput;
use App\Models\Category;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Schema;

class ProductForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Tabs::make('Textes')->columnSpanFull()->tabs([
                Tab::make('Français')->schema([
                    TextInput::make('name.fr')->label('Nom')->required()->maxLength(255),
                    Textarea::make('description.fr')->label('Description')->rows(5),
                    TextInput::make('seo_title.fr')->label('Titre pour Google')->helperText('Facultatif. Sinon, le nom du produit est utilisé.')->maxLength(70),
                    Textarea::make('seo_description.fr')->label('Description pour Google')->rows(2)->maxLength(170),
                ]),
                Tab::make('Arabe')->schema([
                    TextInput::make('name.ar')->label('Nom')->maxLength(255)->extraInputAttributes(['dir' => 'rtl']),
                    Textarea::make('description.ar')->label('Description')->rows(5)->extraInputAttributes(['dir' => 'rtl']),
                    TextInput::make('seo_title.ar')->label('Titre pour Google')->helperText('Facultatif. Sinon, le nom du produit est utilisé.')->maxLength(70)->extraInputAttributes(['dir' => 'rtl']),
                    Textarea::make('seo_description.ar')->label('Description pour Google')->rows(2)->maxLength(170)->extraInputAttributes(['dir' => 'rtl']),
                ]),
                Tab::make('Anglais')->schema([
                    TextInput::make('name.en')->label('Nom')->maxLength(255),
                    Textarea::make('description.en')->label('Description')->rows(5),
                    TextInput::make('seo_title.en')->label('Titre pour Google')->helperText('Facultatif. Sinon, le nom du produit est utilisé.')->maxLength(70),
                    Textarea::make('seo_description.en')->label('Description pour Google')->rows(2)->maxLength(170),
                ]),
            ]),
            TextInput::make('slug')->label('Adresse web')->helperText('Lettres, chiffres et tirets. Exemple : hoodie-noir')->required()->regex('/^[a-z0-9]+(-[a-z0-9]+)*$/')->maxLength(255)->unique(ignoreRecord: true),
            Select::make('category_id')->label('Catégorie')->options(fn () => Category::orderBy('position')->get()->mapWithKeys(fn (Category $c) => [$c->id => $c->t('name')]))->required(),
            PriceInput::make('price')->label('Prix')->required(),
            CheckboxList::make('audiences')->label('Rayons')->options(Audience::class)->required(),
            Repeater::make('images')->label('Photos')->relationship()->orderColumn('position')->defaultItems(0)->addActionLabel('Ajouter une photo')->columnSpanFull()->schema([
                FileUpload::make('path')->label('Photo')->disk('public')->directory('produits')->image()->acceptedFileTypes(['image/jpeg', 'image/png', 'image/webp'])->maxSize(5120)->required(),
                TextInput::make('alt.fr')->label('Ce que montre la photo')->maxLength(255),
            ]),
            Select::make('custom_shape')->label('For You')->options(CustomShape::class)->placeholder('Non personnalisable')->helperText('Choisissez la forme de l’article pour que les clients puissent le personnaliser.'),
            Toggle::make('is_published')->label('Publié sur le site')->default(false),
        ]);
    }
}
