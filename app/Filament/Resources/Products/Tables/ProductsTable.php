<?php

namespace App\Filament\Resources\Products\Tables;

use App\Models\Product;
use App\Support\Money;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class ProductsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name.fr')->label('Nom')->searchable(query: fn (Builder $query, string $search) => $query->where('name->fr', 'like', "%{$search}%")),
                TextColumn::make('category.name.fr')->label('Catégorie'),
                TextColumn::make('price')->label('Prix')->formatStateUsing(fn (int $state) => number_format($state / 1000, 3, ',', ' ').' DT')->sortable()
                    ->description(fn (Product $record) => ($promotion = $record->promotion()) ? "-{$promotion->percent} % : ".Money::format($record->reduced()) : null),
                TextColumn::make('variants_count')->label('Déclinaisons')->counts('variants'),
                IconColumn::make('is_published')->label('Publié')->boolean(),
            ])
            ->defaultSort('id', 'desc')
            ->recordActions([EditAction::make()]);
    }
}
