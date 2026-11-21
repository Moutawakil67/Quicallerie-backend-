<?php

namespace Database\Seeders;

use App\Models\Permission;
use App\Models\Role;
use Illuminate\Database\Seeder;

class RolePermissionSeeder extends Seeder
{
    public function run(): void
    {
        $matrice = [
            'auth.connexion'          => [Role::ADMIN, Role::CAISSIER, Role::MAGASINIER],
            'utilisateurs.gerer'      => [Role::ADMIN],
            'agences.gerer'           => [Role::ADMIN],
            'categories.gerer'        => [Role::ADMIN],
            'produits.consulter'      => [Role::ADMIN, Role::CAISSIER, Role::MAGASINIER],
            'produits.gerer'          => [Role::ADMIN, Role::MAGASINIER],
            'stock.consulter'         => [Role::ADMIN, Role::CAISSIER, Role::MAGASINIER],
            'stock.mouvement'         => [Role::ADMIN, Role::MAGASINIER],
            'ventes.creer'            => [Role::ADMIN, Role::CAISSIER],
            'ventes.consulter'        => [Role::ADMIN, Role::CAISSIER],
            'tableau_de_bord.global'  => [Role::ADMIN],
            'tableau_de_bord.agence'  => [Role::ADMIN, Role::CAISSIER, Role::MAGASINIER],
        ];

        foreach ($matrice as $codePermission => $codesRoles) {
            $permission = Permission::where('code', $codePermission)->firstOrFail();
            $roleIds = Role::whereIn('code', $codesRoles)->pluck('id');

            $permission->roles()->sync($roleIds);
        }
    }
}