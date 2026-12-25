<?php

namespace App\Filament\Resources\Products\RelationManagers;

use App\Filament\Support\PriceInput;
use App\Models\Color;
use App\Models\ProductVariant;
use App\Models\Store;
use App\Services\StockService;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TagsInput;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Validation\ValidationException;

class VariantsRelationManager extends RelationManager
{
    protected static string $relationship = 'variants';

    protected static ?string $title = 'Tailles, couleurs et stock';

    public function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('sku')->label('Référence')->required()->maxLength(64)->unique(ignoreRecord: true),
            PriceInput::make('price')->label('Prix particulier')->helperText('Vide : prix du produit.'),
            Toggle::make('is_active')->label('En vente'),
        ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('sku')
            ->modelLabel('déclinaison')
            ->pluralModelLabel('déclinaisons')
            ->modifyQueryUsing(fn ($query) => $query->with(['color', 'stockLevels.store']))
            ->columns([
                TextColumn::make('color.name.fr')->label('Couleur')->placeholder('Sans couleur'),
                TextColumn::make('size')->label('Taille')->placeholder('Taille unique'),
                TextColumn::make('sku')->label('Référence')->searchable(),
                TextColumn::make('stock')->label('Stock par magasin')->listWithLineBreaks()->placeholder('Aucun stock')
                    ->state(fn (ProductVariant $record) => $record->stockLevels->map(fn ($l) => "{$l->store->name} : {$l->quantity}")->all()),
                IconColumn::make('is_active')->label('En vente')->boolean(),
            ])
            ->headerActions([
                Action::make('generate')
                    ->label('Ajouter des tailles et couleurs')
                    ->schema([
                        Select::make('colors')->label('Couleurs')->multiple()->options(fn () => self::colors()),
                        TagsInput::make('sizes')->label('Tailles')->placeholder('Tapez une taille puis Entrée')->suggestions(['XS', 'S', 'M', 'L', 'XL', 'XXL'])->nestedRecursiveRules(['max:20']),
                    ])
                    ->action(fn (array $data) => $this->generate($data['colors'] ?? [], $data['sizes'] ?? [])),
            ])
            ->recordActions([
                Action::make('count')
                    ->label('Stock')
                    ->modalHeading('Saisir la quantité comptée')
                    ->schema([
                        Select::make('store_id')->label('Magasin')->options(fn () => self::stores())->required(),
                        TextInput::make('quantity')->label('Quantité en magasin')->integer()->minValue(0)->maxValue(100000)->required(),
                        TextInput::make('note')->label('Note')->maxLength(255),
                    ])
                    ->action(fn (ProductVariant $record, array $data) => $this->attempt(fn () => app(StockService::class)->setCount(
                        Store::findOrFail($data['store_id']), $record, (int) $data['quantity'], $data['note'] ?? null,
                    ))),
                Action::make('transfer')
                    ->label('Transférer')
                    ->modalHeading('Transférer entre deux magasins')
                    ->schema([
                        Select::make('from')->label('Depuis')->options(fn () => self::stores())->required(),
                        Select::make('to')->label('Vers')->options(fn () => self::stores())->required(),
                        TextInput::make('quantity')->label('Quantité')->integer()->minValue(1)->required(),
                        TextInput::make('note')->label('Note')->maxLength(255),
                    ])
                    ->action(fn (ProductVariant $record, array $data) => $this->attempt(fn () => app(StockService::class)->transfer(
                        Store::findOrFail($data['from']), Store::findOrFail($data['to']), $record, (int) $data['quantity'], $data['note'] ?? null,
                    ))),
                EditAction::make(),
                DeleteAction::make()->visible(fn (ProductVariant $record) => ! $record->movements()->exists()),
            ]);
    }

    /** @param array<int|string> $colors @param array<string> $sizes */
    private function generate(array $colors, array $sizes): void
    {
        $product = $this->getOwnerRecord();
        $sizes = array_unique(array_filter(array_map('trim', $sizes), 'strlen'));
        $created = 0;

        foreach ($colors ?: [null] as $color) {
            foreach ($sizes ?: [null] as $size) {
                if ($product->variants()->where('color_id', $color)->where('size', $size)->exists()) {
                    continue;
                }
                $variant = $product->variants()->create(['color_id' => $color, 'size' => $size, 'sku' => (string) str()->uuid()]);
                $variant->update(['sku' => sprintf('BE-%05d', $variant->id)]);
                $created++;
            }
        }

        Notification::make()->success()->title("{$created} déclinaison(s) ajoutée(s)")->send();
    }

    private function attempt(callable $callback): void
    {
        try {
            $callback();
            Notification::make()->success()->title('Stock mis à jour')->send();
        } catch (ValidationException $e) {
            Notification::make()->danger()->title($e->getMessage())->send();
        }
    }

    private static function stores(): array
    {
        return Store::where('is_active', true)->orderBy('name')->pluck('name', 'id')->all();
    }

    private static function colors(): array
    {
        return Color::all()->mapWithKeys(fn (Color $c) => [$c->id => $c->t('name')])->all();
    }
}
