<?php

namespace App\Filament\Resources\Categories\Schemas;

use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;

class CategoryForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('name.fr')->label('Nom en français')->required()->maxLength(255),
            TextInput::make('name.ar')->label('Nom en arabe')->maxLength(255)->extraInputAttributes(['dir' => 'rtl']),
            TextInput::make('name.en')->label('Nom en anglais')->maxLength(255),
            TextInput::make('slug')->label('Adresse web')->helperText('Lettres, chiffres et tirets. Exemple : hoodie-noir')->required()->regex('/^[a-z0-9]+(-[a-z0-9]+)*$/')->maxLength(255)->unique(ignoreRecord: true),
            TextInput::make('position')->label('Ordre d’affichage')->integer()->minValue(0)->default(0)->required(),
            Toggle::make('is_accessory')->label('Rayon Chaussures et accessoires'),
            Toggle::make('is_active')->label('Visible sur le site')->default(true),
        ]);
    }
}
