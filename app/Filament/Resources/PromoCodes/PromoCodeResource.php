<?php

namespace App\Filament\Resources\PromoCodes;

use App\Enums\PromoCodeType;
use App\Filament\Support\PriceInput;
use App\Models\PromoCode;
use App\Support\Money;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Radio;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use UnitEnum;

class PromoCodeResource extends Resource
{
    protected static ?string $model = PromoCode::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedTicket;

    protected static string|UnitEnum|null $navigationGroup = 'Promotions';

    protected static ?int $navigationSort = 2;

    protected static ?string $navigationLabel = 'Codes promo';

    protected static ?string $modelLabel = 'code promo';

    protected static ?string $pluralModelLabel = 'codes promo';

    public static function form(Schema $schema): Schema
    {
        $is = fn (Get $get, PromoCodeType $type) => in_array($get('type'), [$type, $type->value], true);

        return $schema->columns(2)->components([
            TextInput::make('code')->label('Code')->placeholder('Exemple : RENTREE10')->helperText('Lettres sans accent, chiffres et tirets. Le client peut l’écrire en minuscules.')
                ->required()->maxLength(30)->regex('/^[A-Za-z0-9-]{3,30}$/')->unique(ignoreRecord: true)->columnSpanFull()
                ->suffixAction(Action::make('random')->label('Créer un code au hasard')->icon(Heroicon::OutlinedArrowPath)
                    ->action(fn (Set $set) => $set('code', 'BE-'.substr(str_shuffle('ABCDEFGHJKMNPQRSTUVWXYZ23456789'), 0, 7)))),
            Radio::make('type')->label('Avantage')->options(PromoCodeType::class)->default(PromoCodeType::Percent->value)->live()->required()->columnSpanFull(),
            TextInput::make('percent')->label('Remise')->suffix('%')->integer()->minValue(1)->maxValue(100)->required()->visible(fn (Get $get) => $is($get, PromoCodeType::Percent)),
            PriceInput::make('amount')->label('Remise')->minValue(0.1)->required()->visible(fn (Get $get) => $is($get, PromoCodeType::Amount)),
            PriceInput::make('min_subtotal')->label('Montant minimum d’articles')->helperText('Vide : pas de minimum.'),
            DateTimePicker::make('starts_at')->label('Début')->seconds(false)->helperText('Vide : tout de suite.'),
            DateTimePicker::make('ends_at')->label('Fin')->seconds(false)->after('starts_at')->helperText('Vide : pas de date de fin.'),
            TextInput::make('max_uses')->label('Nombre d’utilisations')->integer()->minValue(1)->helperText('Pour tous les clients ensemble. Vide : sans limite.'),
            Toggle::make('once_per_phone')->label('Une seule fois par numéro de téléphone')->default(true)->columnSpanFull(),
            Toggle::make('with_promotions')->label('Valable aussi sur les articles en promotion')->default(false)->columnSpanFull()->hidden(fn (Get $get) => $is($get, PromoCodeType::Shipping)),
            Toggle::make('is_active')->label('Actif')->default(true)->columnSpanFull(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn ($query) => $query->withCount('uses')->withSum('uses', 'discount'))
            ->columns([
                TextColumn::make('code')->label('Code')->searchable()->copyable()->weight('bold'),
                TextColumn::make('gain')->label('Avantage')->state(fn (PromoCode $record) => match ($record->type) {
                    PromoCodeType::Percent => "-{$record->percent} %",
                    PromoCodeType::Amount => '-'.Money::format($record->amount),
                    PromoCodeType::Shipping => 'Livraison gratuite',
                }),
                TextColumn::make('uses_count')->label('Utilisations')->formatStateUsing(fn (int $state, PromoCode $record) => $record->max_uses ? "$state sur {$record->max_uses}" : (string) $state),
                TextColumn::make('uses_sum_discount')->label('Remises accordées')->placeholder('Aucune')->formatStateUsing(fn ($state) => Money::format((int) $state)),
                TextColumn::make('ends_at')->label('Fin')->placeholder('Sans fin')->dateTime('d/m/Y H:i')->sortable(),
                TextColumn::make('state')->label('État')->badge()->state(fn (PromoCode $record) => $record->state())->color(fn (string $state) => $state === 'En cours' ? 'success' : 'gray'),
            ])
            ->defaultSort('id', 'desc')
            ->recordActions([EditAction::make(), DeleteAction::make()->modalDescription('Les commandes passées gardent leur remise et le nom du code.')]);
    }

    public static function getPages(): array
    {
        return ['index' => Pages\ManagePromoCodes::route('/')];
    }
}
