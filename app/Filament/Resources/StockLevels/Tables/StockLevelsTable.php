<?php

namespace App\Filament\Resources\StockLevels\Tables;

use App\Models\StockLevel;
use App\Models\Store;
use App\Services\StockService;
use Closure;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Validation\ValidationException;

class StockLevelsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('variant.product.name.fr')->label('Produit')
                    ->searchable(query: fn (Builder $query, string $search) => $query->whereHas('variant.product', fn (Builder $q) => $q->where('name->fr', 'like', "%{$search}%"))),
                TextColumn::make('variant.color.name.fr')->label('Couleur')->placeholder('Sans couleur'),
                TextColumn::make('variant.size')->label('Taille')->placeholder('Taille unique'),
                TextColumn::make('variant.sku')->label('Référence')->searchable(),
                TextColumn::make('store.name')->label('Magasin'),
                TextColumn::make('quantity')->label('Quantité')->sortable(),
            ])
            ->filters([
                SelectFilter::make('store')->label('Magasin')->relationship('store', 'name')->visible(fn () => auth()->user()->can('viewAny', Store::class)),
                Filter::make('empty')->label('En rupture')->query(fn (Builder $query) => $query->where('quantity', 0)),
            ])
            ->recordActions([
                Action::make('count')
                    ->label('Compter')
                    ->authorize('update')
                    ->modalHeading('Saisir la quantité comptée')
                    ->schema([
                        TextInput::make('quantity')->label('Quantité en magasin')->integer()->minValue(0)->maxValue(100000)->required(),
                        TextInput::make('note')->label('Note')->maxLength(255),
                    ])
                    ->action(fn (StockLevel $record, array $data) => self::attempt(fn () => app(StockService::class)
                        ->setCount($record->store, $record->variant, (int) $data['quantity'], $data['note'] ?? null))),
                Action::make('transfer')
                    ->label('Transférer')
                    ->authorize('update')
                    ->modalHeading(fn (StockLevel $record) => "Transférer depuis {$record->store->name}")
                    ->schema([
                        Select::make('to')->label('Vers')->required()
                            ->options(fn (StockLevel $record) => Store::where('is_active', true)->whereKeyNot($record->store_id)->orderBy('name')->pluck('name', 'id')),
                        TextInput::make('quantity')->label('Quantité')->integer()->minValue(1)->required(),
                        TextInput::make('note')->label('Note')->maxLength(255),
                    ])
                    ->action(fn (StockLevel $record, array $data) => self::attempt(fn () => app(StockService::class)
                        ->transfer($record->store, Store::findOrFail($data['to']), $record->variant, (int) $data['quantity'], $data['note'] ?? null))),
            ]);
    }

    private static function attempt(Closure $callback): void
    {
        try {
            $callback();
            Notification::make()->success()->title('Stock mis à jour')->send();
        } catch (ValidationException $e) {
            Notification::make()->danger()->title($e->getMessage())->send();
        }
    }
}
