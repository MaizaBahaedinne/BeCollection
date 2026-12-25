<?php

namespace App\Filament\Resources\Users\Schemas;

use App\Enums\Role;
use App\Models\Store;
use App\Models\User;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;

class UserForm
{
    public static function configure(Schema $schema): Schema
    {
        $isAdmin = fn (Get $get) => in_array($get('role'), [Role::Admin, Role::Admin->value], true);
        $isSelf = fn (?User $record) => $record?->is(auth()->user()) ?? false;

        return $schema->components([
            TextInput::make('name')->label('Nom')->required()->maxLength(255),
            TextInput::make('email')->label('E-mail')->email()->required()->maxLength(255)->unique(ignoreRecord: true),
            TextInput::make('password')->label('Mot de passe')->password()->revealable()->minLength(10)->maxLength(255)
                ->required(fn (string $operation) => $operation === 'create')
                ->dehydrated(fn (?string $state) => filled($state))
                ->helperText(fn (string $operation) => $operation === 'edit' ? 'Vide : mot de passe inchangé.' : '10 caractères minimum.'),
            Select::make('role')->label('Rôle')->options(Role::class)->required()->live()->disabled($isSelf),
            Select::make('store_id')->label('Magasin')->options(fn () => Store::orderBy('name')->pluck('name', 'id'))
                ->hidden($isAdmin)->required(fn (Get $get) => ! $isAdmin($get)),
        ]);
    }
}
