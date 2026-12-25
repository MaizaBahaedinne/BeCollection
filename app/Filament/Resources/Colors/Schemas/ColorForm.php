<?php

namespace App\Filament\Resources\Colors\Schemas;

use Filament\Forms\Components\ColorPicker;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class ColorForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('name.fr')->label('Nom en français')->required()->maxLength(255),
            TextInput::make('name.ar')->label('Nom en arabe')->maxLength(255)->extraInputAttributes(['dir' => 'rtl']),
            TextInput::make('name.en')->label('Nom en anglais')->maxLength(255),
            ColorPicker::make('hex')->label('Couleur')->required()->regex('/^#[0-9a-fA-F]{6}$/'),
        ]);
    }
}
