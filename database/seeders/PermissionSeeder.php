<?php

namespace Database\Seeders;

use App\Models\Permission;
use Illuminate\Database\Seeder;

class PermissionSeeder extends Seeder
{
    public function run(): void
    {
        $permissions = [
            // Auth & Users
            ['code' => 'auth.login', 'libelle' => 'Connexion', 'description' => 'Se connecter au système'],
            ['code' => 'auth.logout', 'libelle' => 'Déconnexion', 'description' => 'Se déconnecter'],
            ['code' => 'auth.me', 'libelle' => 'Voir son compte', 'description' => 'Consulter ses informations'],
            ['code' => 'utilisateurs.gerer', 'libelle' => 'Gérer utilisateurs', 'description' => 'Créer/modifier/désactiver utilisateurs'],
            ['code' => 'utilisateurs.lire', 'libelle' => 'Lire utilisateurs', 'description' => 'Consulter la liste des utilisateurs'],
            ['code' => 'utilisateurs.desactiver', 'libelle' => 'Désactiver utilisateur', 'description' => 'Désactiver un compte utilisateur'],
            ['code' => 'utilisateurs.changer_role', 'libelle' => 'Changer rôle utilisateur', 'description' => 'Modifier le rôle d\'un utilisateur'],

            // Agences & Paramètres
            ['code' => 'agences.gerer', 'libelle' => 'Gérer agences', 'description' => 'Créer/modifier/désactiver agences'],
            ['code' => 'agences.lire', 'libelle' => 'Lire agences', 'description' => 'Consulter la liste des agences'],
            ['code' => 'parametres.lire', 'libelle' => 'Lire paramètres', 'description' => 'Consulter les paramètres'],
            ['code' => 'parametres.gerer', 'libelle' => 'Gérer paramètres', 'description' => 'Modifier les paramètres'],

            // Produits & Catalogue
            ['code' => 'categories.gerer', 'libelle' => 'Gérer catégories', 'description' => 'Créer/modifier catégories'],
            ['code' => 'categories.lire', 'libelle' => 'Lire catégories', 'description' => 'Consulter les catégories'],
            ['code' => 'produits.creer', 'libelle' => 'Créer produit', 'description' => 'Ajouter un nouveau produit'],
            ['code' => 'produits.modifier', 'libelle' => 'Modifier produit', 'description' => 'Modifier un produit existant'],
            ['code' => 'produits.desactiver', 'libelle' => 'Désactiver produit', 'description' => 'Désactiver un produit'],
            ['code' => 'produits.lire', 'libelle' => 'Lire produits', 'description' => 'Consulter le catalogue'],

            // Stock, Pertes & Retours
            ['code' => 'stock.lire', 'libelle' => 'Lire stock', 'description' => 'Consulter le stock'],
            ['code' => 'stock.mouvements', 'libelle' => 'Mouvements de stock', 'description' => 'Enregistrer entrées/sorties'],
            ['code' => 'stock.pertes', 'libelle' => 'Enregistrer pertes', 'description' => 'Enregistrer des pertes de stock'],
            ['code' => 'retours.creer', 'libelle' => 'Créer retour', 'description' => 'Enregistrer un retour client ou fournisseur'],
            ['code' => 'retours.lire', 'libelle' => 'Lire retours', 'description' => 'Consulter les retours'],

            // Ventes & Paiements
            ['code' => 'ventes.creer', 'libelle' => 'Créer vente', 'description' => 'Enregistrer une vente'],
            ['code' => 'ventes.annuler', 'libelle' => 'Annuler vente', 'description' => 'Annuler une vente (admin uniquement)'],
            ['code' => 'ventes.lire', 'libelle' => 'Lire ventes', 'description' => 'Consulter les ventes'],
            ['code' => 'paiements.creer', 'libelle' => 'Créer paiement', 'description' => 'Enregistrer un paiement sur vente à crédit'],
            ['code' => 'paiements.lire', 'libelle' => 'Lire paiements', 'description' => 'Consulter les paiements'],

            // Remises
            ['code' => 'remises.demander', 'libelle' => 'Demander remise', 'description' => 'Créer une demande de remise'],
            ['code' => 'remises.approuver', 'libelle' => 'Approuver remise', 'description' => 'Approuver une remise'],
            ['code' => 'remises.refuser', 'libelle' => 'Refuser remise', 'description' => 'Refuser une remise'],
            ['code' => 'remises.lire', 'libelle' => 'Lire remises', 'description' => 'Consulter les remises'],

            // Clients
            ['code' => 'clients.creer', 'libelle' => 'Créer client', 'description' => 'Ajouter un nouveau client'],
            ['code' => 'clients.modifier', 'libelle' => 'Modifier client', 'description' => 'Modifier un client'],
            ['code' => 'clients.desactiver', 'libelle' => 'Désactiver client', 'description' => 'Désactiver un client'],
            ['code' => 'clients.lire', 'libelle' => 'Lire clients', 'description' => 'Consulter la liste des clients'],
            ['code' => 'clients.dettes', 'libelle' => 'Gérer dettes clients', 'description' => 'Voir les dettes clients'],
            ['code' => 'clients.classement', 'libelle' => 'Classement clients', 'description' => 'Voir le classement fidélité'],

            // Devis & Réservations
            ['code' => 'devis.creer', 'libelle' => 'Créer devis', 'description' => 'Créer un devis'],
            ['code' => 'devis.modifier', 'libelle' => 'Modifier devis', 'description' => 'Modifier un devis'],
            ['code' => 'devis.lire', 'libelle' => 'Lire devis', 'description' => 'Consulter les devis'],
            ['code' => 'devis.convertir', 'libelle' => 'Convertir devis', 'description' => 'Convertir un devis en vente'],
            ['code' => 'reservations.creer', 'libelle' => 'Créer réservation', 'description' => 'Créer une réservation'],
            ['code' => 'reservations.lire', 'libelle' => 'Lire réservations', 'description' => 'Consulter les réservations'],
            ['code' => 'reservations.liberer', 'libelle' => 'Libérer réservation', 'description' => 'Libérer manuellement une réservation'],

            // Fournisseurs & Commandes
            ['code' => 'fournisseurs.creer', 'libelle' => 'Créer fournisseur', 'description' => 'Ajouter un fournisseur'],
            ['code' => 'fournisseurs.modifier', 'libelle' => 'Modifier fournisseur', 'description' => 'Modifier un fournisseur'],
            ['code' => 'fournisseurs.lire', 'libelle' => 'Lire fournisseurs', 'description' => 'Consulter les fournisseurs'],
            ['code' => 'commandes.creer', 'libelle' => 'Créer commande', 'description' => 'Créer une commande fournisseur'],
            ['code' => 'commandes.lire', 'libelle' => 'Lire commandes', 'description' => 'Consulter les commandes'],
            ['code' => 'commandes.receptionner', 'libelle' => 'Réceptionner commande', 'description' => 'Réceptionner une livraison fournisseur'],

            // Transferts
            ['code' => 'transferts.creer', 'libelle' => 'Créer transfert', 'description' => 'Créer un transfert de stock'],
            ['code' => 'transferts.valider', 'libelle' => 'Valider transfert', 'description' => 'Valider un transfert'],
            ['code' => 'transferts.annuler', 'libelle' => 'Annuler transfert', 'description' => 'Annuler un transfert'],
            ['code' => 'transferts.lire', 'libelle' => 'Lire transferts', 'description' => 'Consulter les transferts'],

            // Dépenses, Clôtures & Livraisons
            ['code' => 'depenses.creer', 'libelle' => 'Créer dépense', 'description' => 'Enregistrer une dépense'],
            ['code' => 'depenses.lire', 'libelle' => 'Lire dépenses', 'description' => 'Consulter les dépenses'],
            ['code' => 'clotures.creer', 'libelle' => 'Créer clôture', 'description' => 'Clôturer la caisse'],
            ['code' => 'clotures.lire', 'libelle' => 'Lire clôtures', 'description' => 'Consulter les clôtures'],
            ['code' => 'livraisons.creer', 'libelle' => 'Créer bon de livraison', 'description' => 'Créer un bon de livraison'],
            ['code' => 'livraisons.lire', 'libelle' => 'Lire bons de livraison', 'description' => 'Consulter les bons de livraison'],
            ['code' => 'livraisons.statut', 'libelle' => 'Changer statut livraison', 'description' => 'Mettre à jour le statut d\'une livraison'],

            // Dashboard, Documents, Journal & Sync
            ['code' => 'dashboard.direction', 'libelle' => 'Dashboard direction', 'description' => 'Consulter le tableau de bord global'],
            ['code' => 'dashboard.agence', 'libelle' => 'Dashboard agence', 'description' => 'Consulter le tableau de bord de son agence'],
            ['code' => 'documents.lire', 'libelle' => 'Télécharger documents PDF', 'description' => 'Télécharger les documents PDF'],
            ['code' => 'journal.lire', 'libelle' => 'Lire journal', 'description' => 'Consulter le journal d\'audit'],
            ['code' => 'sync.executer', 'libelle' => 'Synchroniser hors ligne', 'description' => 'Exécuter un lot de synchronisation'],
        ];

        foreach ($permissions as $permission) {
            Permission::updateOrCreate(['code' => $permission['code']], $permission);
        }
    }
}
