<?php

namespace App\Console\Commands;

use App\Enums\Role;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;

class CreateAdmin extends Command
{
    protected $signature = 'be:admin';

    protected $description = 'Crée un compte administrateur';

    public function handle(): int
    {
        $data = [
            'name' => $this->ask('Nom'),
            'email' => $this->ask('E-mail'),
            'password' => $this->secret('Mot de passe (10 caractères minimum)'),
        ];
        $validator = Validator::make($data, [
            'name' => 'required|string|max:255',
            'email' => 'required|email|unique:users',
            'password' => 'required|string|min:10',
        ]);
        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $error) {
                $this->error($error);
            }

            return self::FAILURE;
        }

        $user = new User($data);
        $user->role = Role::Admin;
        $user->save();
        $this->info('Compte administrateur créé.');

        return self::SUCCESS;
    }
}
