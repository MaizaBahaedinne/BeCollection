<?php

namespace App\Filament\Resources\Categories\Tables;

use Filament\Actions\EditAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class CategoriesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name.fr')->label('Nom'),
                TextColumn::make('products_count')->label('Produits')->counts('products'),
                IconColumn::make('is_active')->label('Visible')->boolean(),
            ])
            ->defaultSort('position')
            ->recordActions([EditAction::make()]);
    }
}
