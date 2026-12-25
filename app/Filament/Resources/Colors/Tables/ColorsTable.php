<?php

namespace App\Filament\Resources\Colors\Tables;

use Filament\Actions\EditAction;
use Filament\Tables\Columns\ColorColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class ColorsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                ColorColumn::make('hex')->label('Couleur'),
                TextColumn::make('name.fr')->label('Nom'),
            ])
            ->recordActions([EditAction::make()]);
    }
}
