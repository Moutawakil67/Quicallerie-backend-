<?php

namespace Database\Seeders;

use App\Models\Permission;
use Illuminate\Database\Seeder;

class PermissionSeeder extends Seeder
{
    public function run(): void
    {
        $permissions = [
            ['auth.connexion',          'Se connecter, se déconnecter, voir son profil'],
            ['utilisateurs.gerer',      'Créer, modifier, désactiver les comptes employés'],
            ['agences.gerer',           'Créer et modifier les agences'],
            ['categories.gerer',        'Créer et modifier les catégories'],
            ['produits.consulter',      'Voir le catalogue et les prix'],
            ['produits.gerer',          'Créer, modifier, désactiver un produit'],
            ['stock.consulter',         'Voir les quantités et les alertes de stock bas'],
            ['stock.mouvement',         'Enregistrer des entrées et des sorties de stock'],
            ['ventes.creer',            'Enregistrer une vente au comptant'],
            ['ventes.consulter',        'Lister et voir les ventes'],
            ['tableau_de_bord.global',  'Indicateurs de toutes les agences'],
            ['tableau_de_bord.agence',  'Indicateurs de son agence'],
        ];

        foreach ($permissions as [$code, $libelle]) {
            Permission::updateOrCreate(
                ['code' => $code],
                ['libelle' => $libelle]
            );
        }
    }
}