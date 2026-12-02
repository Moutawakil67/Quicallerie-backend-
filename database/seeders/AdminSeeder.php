<?php

namespace Database\Seeders;

use App\Models\Agence;
use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Seeder;

class AdminSeeder extends Seeder
{
    public function run(): void
    {
        $agence = Agence::first();

        $comptes = [
            ['email' => 'admin@example.com', 'nom' => 'Administrateur', 'password' => 'admin123', 'role' => Role::ADMIN, 'agence_id' => null],
            ['email' => 'responsable@example.com', 'nom' => 'Responsable Cotonou', 'password' => 'password123', 'role' => Role::RESPONSABLE, 'agence_id' => $agence?->id],
            ['email' => 'caissier@example.com', 'nom' => 'Caissier Cotonou', 'password' => 'password123', 'role' => Role::CAISSIER, 'agence_id' => $agence?->id],
            ['email' => 'magasinier@example.com', 'nom' => 'Magasinier Cotonou', 'password' => 'password123', 'role' => Role::MAGASINIER, 'agence_id' => $agence?->id],
        ];

        foreach ($comptes as $compte) {
            $roleId = Role::where('code', $compte['role'])->first()?->id ?? 1;
            User::updateOrCreate(
                ['email' => $compte['email']],
                [
                    'nom' => $compte['nom'],
                    'password' => $compte['password'],
                    'role_id' => $roleId,
                    'agence_id' => $compte['agence_id'],
                    'actif' => true,
                ]
            );
        }
    }
}
