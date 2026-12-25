<?php

namespace App\Filament\Resources\Mockups;

use App\Enums\MockupShape;
use App\Models\Color;
use App\Models\Mockup;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TagsInput;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Table;
use UnitEnum;

class MockupResource extends Resource
{
    protected static ?string $model = Mockup::class;

    protected static ?string $slug = 'maquettes';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedSquare3Stack3d;

    protected static string|UnitEnum|null $navigationGroup = 'For You';

    protected static ?int $navigationSort = 2;

    protected static ?string $navigationLabel = 'Maquettes';

    protected static ?string $modelLabel = 'maquette For You';

    protected static ?string $pluralModelLabel = 'maquettes For You';

    public static function form(Schema $schema): Schema
    {
        $photo = fn (Get $get) => blank($get('shape'));
        $percent = fn (string $name, string $label, int $default, int $min) => TextInput::make("zone.$name")->label($label)->suffix('%')->integer()->minValue($min)->maxValue(100)->default($default)->required();

        return $schema->components([
            TextInput::make('name.fr')->label('Nom en français')->required()->maxLength(255),
            TextInput::make('name.ar')->label('Nom en arabe')->maxLength(255)->extraInputAttributes(['dir' => 'rtl']),
            TextInput::make('name.en')->label('Nom en anglais')->maxLength(255),
            Select::make('shape')->label('Maquette')->options(MockupShape::class)->placeholder('Ma propre photo')->live(),
            Section::make('Votre photo')->visible($photo)->columns(2)->columnSpanFull()->schema([
                ...array_map(fn (string $name, string $label) => FileUpload::make($name)->label($label)->disk('public')->directory('maquettes')->image()
                    ->acceptedFileTypes(['image/jpeg', 'image/png', 'image/webp'])->maxSize(5120)->required($name === 'front_path'), ['front_path', 'back_path'], ['Devant', 'Dos (facultatif)']),
                $percent('left', 'Zone du dessin : depuis la gauche', 30, 0),
                $percent('top', 'Zone du dessin : depuis le haut', 25, 0),
                $percent('width', 'Largeur de la zone', 40, 5),
                $percent('height', 'Hauteur de la zone', 45, 5),
            ]),
            Select::make('color_ids')->label('Couleurs')->hidden($photo)->multiple()->options(fn () => Color::all()->mapWithKeys(fn (Color $c) => [$c->id => $c->t('name')]))->helperText('Vide : toutes les couleurs du site.'),
            TagsInput::make('sizes')->label('Tailles')->placeholder('Tapez une taille puis Entrée')->helperText('Vide : taille unique.')->suggestions(['XS', 'S', 'M', 'L', 'XL', 'XXL'])->nestedRecursiveRules(['max:20']),
            Toggle::make('is_active')->label('Ouverte aux clients')->default(false),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name.fr')->label('Maquette'),
                TextColumn::make('shape')->label('Type')->placeholder('Photo'),
                TextColumn::make('sizes')->label('Tailles')->placeholder('Taille unique')->state(fn (Mockup $record) => implode(', ', $record->sizes ?? [])),
                ToggleColumn::make('is_active')->label('Ouverte aux clients'),
            ])
            ->paginated(false)
            ->reorderable('position')
            ->defaultSort('position')
            ->recordActions([
                Action::make('try')->label('Essayer')->icon(Heroicon::OutlinedEye)->url(fn (Mockup $record) => route('for-you.create', ['locale' => 'fr', 'slug' => $record->slug]), true),
                EditAction::make(),
                DeleteAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return ['index' => Pages\ManageMockups::route('/')];
    }
}
