<?php

namespace Database\Seeders;

use App\Models\Permission;
use App\Models\Role;
use Illuminate\Database\Seeder;

class RolePermissionSeeder extends Seeder
{
    public function run(): void
    {
        $permissionsByCode = Permission::pluck('id', 'code');

        $mapping = [
            Role::ADMIN => $permissionsByCode->keys()->all(),
            Role::RESPONSABLE => [
                'auth.login', 'auth.logout', 'auth.me',
                'agences.lire', 'utilisateurs.lire',
                'categories.lire', 'produits.lire', 'stock.lire',
                'ventes.lire', 'paiements.lire',
                'remises.lire', 'remises.approuver', 'remises.refuser',
                'clients.lire', 'clients.dettes', 'clients.classement',
                'devis.lire', 'reservations.lire', 'reservations.liberer',
                'fournisseurs.lire', 'commandes.lire', 'retours.lire',
                'transferts.lire', 'transferts.valider', 'transferts.annuler',
                'depenses.lire', 'clotures.lire', 'livraisons.lire',
                'dashboard.agence', 'documents.lire', 'journal.lire', 'sync.executer',
            ],
            Role::CAISSIER => [
                'auth.login', 'auth.logout', 'auth.me',
                'categories.lire', 'produits.lire', 'stock.lire',
                'ventes.creer', 'ventes.lire',
                'paiements.creer', 'paiements.lire',
                'remises.demander', 'remises.lire',
                'clients.creer', 'clients.modifier', 'clients.lire', 'clients.dettes',
                'devis.creer', 'devis.modifier', 'devis.lire', 'devis.convertir',
                'reservations.creer', 'reservations.lire',
                'stock.pertes', 'retours.creer', 'retours.lire',
                'depenses.creer', 'depenses.lire',
                'clotures.creer', 'clotures.lire',
                'livraisons.creer', 'livraisons.lire', 'livraisons.statut',
                'dashboard.agence', 'documents.lire', 'sync.executer',
            ],
            Role::MAGASINIER => [
                'auth.login', 'auth.logout', 'auth.me',
                'categories.lire', 'produits.creer', 'produits.modifier', 'produits.desactiver', 'produits.lire',
                'stock.lire', 'stock.mouvements', 'stock.pertes',
                'retours.creer', 'retours.lire',
                'fournisseurs.lire', 'commandes.creer', 'commandes.lire', 'commandes.receptionner',
                'transferts.creer', 'transferts.annuler', 'transferts.lire',
                'livraisons.creer', 'livraisons.lire', 'livraisons.statut',
                'dashboard.agence', 'documents.lire', 'sync.executer',
            ],
        ];

        foreach ($mapping as $roleCode => $codes) {
            $role = Role::where('code', $roleCode)->first();
            if (! $role) {
                continue;
            }

            $ids = collect($codes)
                ->map(fn (string $code) => $permissionsByCode->get($code))
                ->filter()
                ->values()
                ->all();

            $role->permissions()->sync($ids);
        }
    }
}
