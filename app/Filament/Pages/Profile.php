<?php

namespace App\Filament\Pages;

use Filament\Auth\Pages\EditProfile;
use Filament\Forms\Components\FileUpload;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Enums\Width;

class Profile extends EditProfile
{
    protected Width|string|null $maxContentWidth = Width::ThreeExtraLarge;

    public static function getLabel(): string
    {
        return 'Mon profil';
    }

    public function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Mes informations')->schema([
                FileUpload::make('avatar_path')->label('Photo')->avatar()->disk('public')->directory('avatars')->acceptedFileTypes(['image/jpeg', 'image/png', 'image/webp'])->maxSize(2048),
                $this->getNameFormComponent()->label('Nom'),
                $this->getEmailFormComponent()->label('E-mail'),
            ]),
            Section::make('Changer le mot de passe')->id('mot-de-passe')->description('Laissez vide pour garder le mot de passe actuel. 10 caractères minimum.')->schema([
                $this->getPasswordFormComponent()->label('Nouveau mot de passe')->minLength(10),
                $this->getPasswordConfirmationFormComponent()->label('Répétez le nouveau mot de passe'),
            ]),
            // Demandé pour changer l'e-mail ou le mot de passe.
            $this->getCurrentPasswordFormComponent()->label('Mot de passe actuel')->belowContent('Nécessaire pour changer l’e-mail ou le mot de passe.'),
        ]);
    }
}
