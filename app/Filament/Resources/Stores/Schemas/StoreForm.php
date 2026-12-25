<?php

namespace App\Filament\Resources\Stores\Schemas;

use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;

class StoreForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('name')->label('Nom')->required()->maxLength(255),
            TextInput::make('slug')->label('Adresse web')->helperText('Lettres, chiffres et tirets. Exemple : hoodie-noir')->required()->regex('/^[a-z0-9]+(-[a-z0-9]+)*$/')->maxLength(255)->unique(ignoreRecord: true),
            TextInput::make('city')->label('Ville')->maxLength(255),
            TextInput::make('address')->label('Adresse')->maxLength(255),
            TextInput::make('phone')->label('Téléphone')->tel()->maxLength(30),
            Textarea::make('opening_hours')->label('Horaires')->rows(4),
            Toggle::make('pickup_enabled')->label('Retrait en magasin possible')->default(true),
            Toggle::make('ships_online')->label('Expédie les commandes en ligne')->default(true),
            TextInput::make('position')->label('Priorité d’expédition')->helperText('Le plus petit nombre est servi en premier.')->integer()->minValue(0)->default(0)->required(),
            Toggle::make('is_active')->label('Magasin ouvert')->default(true),
        ]);
    }
}
