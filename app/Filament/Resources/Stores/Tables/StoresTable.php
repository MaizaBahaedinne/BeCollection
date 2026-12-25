<?php

namespace App\Filament\Resources\Stores\Tables;

use Filament\Actions\EditAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class StoresTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')->label('Nom')->searchable()->sortable(),
                TextColumn::make('city')->label('Ville')->searchable(),
                TextColumn::make('stock_levels_sum_quantity')->label('Pièces en stock')->sum('stockLevels', 'quantity')->default(0),
                IconColumn::make('pickup_enabled')->label('Retrait')->boolean(),
                IconColumn::make('is_active')->label('Ouvert')->boolean(),
            ])
            ->recordActions([EditAction::make()]);
    }
}
