<?php

namespace App\Console\Commands;

use App\Models\Role;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;

class CreateAdmin extends Command
{
    protected $signature = 'app:create-admin {--nom= : Nom de l\'administrateur} {--email= : Email de l\'administrateur} {--mot-de-passe= : Mot de passe de l\'administrateur}';

    protected $description = 'Créer ou vérifier le compte administrateur par défaut';

    public function handle(): int
    {
        $adminRole = Role::where('code', Role::ADMIN)->first();
        if (! $adminRole) {
            $this->error('Le rôle ADMIN n\'existe pas. Exécutez d\'abord le seeder des rôles.');

            return self::FAILURE;
        }

        $existingAdmin = User::where('role_id', $adminRole->id)->first();
        if ($existingAdmin) {
            $this->info('Un administrateur existe déjà : ' . $existingAdmin->email);

            return self::SUCCESS;
        }

        $name = $this->option('nom') ?? config('admin.name') ?: $this->ask('Nom de l\'administrateur');
        $email = $this->option('email') ?? config('admin.email') ?: $this->ask('Email de l\'administrateur');
        $password = $this->option('mot-de-passe') ?? config('admin.password') ?: $this->secret('Mot de passe de l\'administrateur');

        $validator = Validator::make([
            'email' => $email,
            'password' => $password,
        ], [
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'min:12'],
        ], [
            'min' => 'Le mot de passe doit contenir au moins :min caractères.',
        ]);

        if ($validator->fails()) {
            $this->error('Validation échouée :');
            foreach ($validator->errors()->all() as $error) {
                $this->error('  - ' . $error);
            }

            return self::FAILURE;
        }

        User::create([
            'nom' => $name,
            'email' => $email,
            'password' => Hash::make($password),
            'role_id' => $adminRole->id,
            'agence_id' => null,
            'actif' => true,
        ]);

        $this->info('Compte administrateur créé avec succès : ' . $email);

        return self::SUCCESS;
    }
}