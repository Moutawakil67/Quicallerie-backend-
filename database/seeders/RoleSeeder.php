<?php

namespace Database\Seeders;

use App\Models\Role;
use Illuminate\Database\Seeder;

class RoleSeeder extends Seeder
{
    public function run(): void
    {
        $roles = [
            [Role::ADMIN,        'Administrateur (patron ou gérant)', 'Accès à toutes les agences'],
            [Role::RESPONSABLE,  'Responsable d\'agence', 'Gère son agence uniquement'],
            [Role::CAISSIER,     'Caissier', 'Ventes et consultation, limité à son agence'],
            [Role::MAGASINIER,   'Magasinier', 'Stock, limité à son agence'],
        ];

        foreach ($roles as [$code, $libelle, $description]) {
            Role::updateOrCreate(
                ['code' => $code],
                ['libelle' => $libelle, 'description' => $description]
            );
        }
    }
}