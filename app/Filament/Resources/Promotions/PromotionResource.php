<?php

namespace App\Filament\Resources\Promotions;

use App\Enums\PromotionScope;
use App\Models\Category;
use App\Models\Product;
use App\Models\Promotion;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Radio;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use UnitEnum;

class PromotionResource extends Resource
{
    protected static ?string $model = Promotion::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedReceiptPercent;

    protected static string|UnitEnum|null $navigationGroup = 'Promotions';

    protected static ?int $navigationSort = 1;

    protected static ?string $navigationLabel = 'Prix barrés';

    protected static ?string $modelLabel = 'promotion';

    protected static ?string $pluralModelLabel = 'promotions';

    public static function form(Schema $schema): Schema
    {
        $is = fn (Get $get, PromotionScope $scope) => in_array($get('scope'), [$scope, $scope->value], true);

        return $schema->columns(2)->components([
            TextInput::make('name')->label('Nom')->helperText('Pour vous. Les clients ne le voient pas.')->required()->maxLength(255),
            TextInput::make('percent')->label('Réduction')->suffix('%')->integer()->minValue(1)->maxValue(90)->required()
                ->helperText('Le prix est arrondi aux 100 millimes inférieurs.'),
            Radio::make('scope')->label('S’applique à')->options(PromotionScope::class)->default(PromotionScope::Products->value)->live()->required()->columnSpanFull(),
            Select::make('categories')->label('Catégories')->relationship('categories', 'slug')->getOptionLabelFromRecordUsing(fn (Category $record) => $record->t('name', 'fr'))
                ->multiple()->preload()->columnSpanFull()->visible(fn (Get $get) => $is($get, PromotionScope::Categories))->required(),
            Select::make('products')->label('Produits')->relationship('products', 'slug')->getOptionLabelFromRecordUsing(fn (Product $record) => $record->t('name', 'fr'))
                ->multiple()->preload()->columnSpanFull()->visible(fn (Get $get) => $is($get, PromotionScope::Products))->required(),
            DateTimePicker::make('starts_at')->label('Début')->seconds(false)->default(fn () => now()->startOfMinute())->required(),
            DateTimePicker::make('ends_at')->label('Fin')->seconds(false)->after('starts_at')->required()->helperText('Affichée sur la fiche du produit.'),
            Toggle::make('is_active')->label('Active')->default(true)->columnSpanFull()->helperText('Si un produit a deux promotions, seule la plus forte s’applique.'),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')->label('Nom')->searchable(),
                TextColumn::make('percent')->label('Réduction')->formatStateUsing(fn (int $state) => "-$state %"),
                TextColumn::make('scope')->label('S’applique à'),
                TextColumn::make('starts_at')->label('Début')->dateTime('d/m/Y H:i')->sortable(),
                TextColumn::make('ends_at')->label('Fin')->dateTime('d/m/Y H:i')->sortable(),
                TextColumn::make('state')->label('État')->badge()->state(fn (Promotion $record) => $record->state())->color(fn (string $state) => $state === 'En cours' ? 'success' : 'gray'),
            ])
            ->defaultSort('id', 'desc')
            ->recordActions([EditAction::make(), DeleteAction::make()]);
    }

    public static function getPages(): array
    {
        return ['index' => Pages\ManagePromotions::route('/')];
    }
}
