<?php

use App\Http\Controllers\Api\AgenceController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\BonLivraisonController;
use App\Http\Controllers\Api\CategorieController;
use App\Http\Controllers\Api\ClientController;
use App\Http\Controllers\Api\ClotureController;
use App\Http\Controllers\Api\CommandeController;
use App\Http\Controllers\Api\DashboardController;
use App\Http\Controllers\Api\DepenseController;
use App\Http\Controllers\Api\DevisController;
use App\Http\Controllers\Api\DocumentController;
use App\Http\Controllers\Api\FournisseurController;
use App\Http\Controllers\Api\JournalActionController;
use App\Http\Controllers\Api\MouvementStockController;
use App\Http\Controllers\Api\PaiementController;
use App\Http\Controllers\Api\ParametreController;
use App\Http\Controllers\Api\PerteController;
use App\Http\Controllers\Api\ProduitController;
use App\Http\Controllers\Api\RemiseController;
use App\Http\Controllers\Api\ReservationController;
use App\Http\Controllers\Api\RetourController;
use App\Http\Controllers\Api\StockController;
use App\Http\Controllers\Api\SyncController;
use App\Http\Controllers\Api\TransfertController;
use App\Http\Controllers\Api\UtilisateurController;
use App\Http\Controllers\Api\VenteController;
use Illuminate\Support\Facades\Route;

$registerApiRoutes = function () {
    Route::post('/auth/login', [AuthController::class, 'login'])->middleware('throttle:5,1');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:5,1');

    Route::middleware(['auth:sanctum', 'compte.actif'])->group(function () {
        Route::post('/auth/logout', [AuthController::class, 'logout']);
        Route::post('/logout', [AuthController::class, 'logout']);
        Route::get('/auth/me', [AuthController::class, 'me']);
        Route::get('/me', [AuthController::class, 'me']);

        // Utilisateurs (/utilisateurs et alias /users)
        foreach (['utilisateurs', 'users'] as $prefix) {
            Route::prefix($prefix)->group(function () {
                Route::get('/', [UtilisateurController::class, 'index'])->middleware('permission:utilisateurs.lire');
                Route::post('/', [UtilisateurController::class, 'store'])->middleware('permission:utilisateurs.gerer');
                Route::get('/{utilisateur}', [UtilisateurController::class, 'show'])->middleware('permission:utilisateurs.lire');
                Route::put('/{utilisateur}', [UtilisateurController::class, 'update'])->middleware('permission:utilisateurs.gerer');
                Route::patch('/{utilisateur}/activation', [UtilisateurController::class, 'activation'])->middleware('permission:utilisateurs.gerer');
                Route::patch('/{utilisateur}/desactiver', [UtilisateurController::class, 'activation'])->middleware('permission:utilisateurs.gerer');
                Route::patch('/{utilisateur}/toggle', [UtilisateurController::class, 'activation'])->middleware('permission:utilisateurs.gerer');
                Route::patch('/{utilisateur}/role', [UtilisateurController::class, 'changerRole'])->middleware('permission:utilisateurs.changer_role');
            });
        }

        // Agences (R8 : désactivation logique uniquement)
        Route::prefix('agences')->group(function () {
            Route::get('/', [AgenceController::class, 'index'])->middleware('permission:agences.lire');
            Route::post('/', [AgenceController::class, 'store'])->middleware('permission:agences.gerer');
            Route::get('/{agence}', [AgenceController::class, 'show'])->middleware('permission:agences.lire');
            Route::put('/{agence}', [AgenceController::class, 'update'])->middleware('permission:agences.gerer');
            Route::patch('/{agence}/desactiver', [AgenceController::class, 'desactiver'])->middleware('permission:agences.gerer');
            Route::patch('/{agence}/toggle', [AgenceController::class, 'desactiver'])->middleware('permission:agences.gerer');
        });

        // Paramètres & Journal
        Route::get('/parametres', [ParametreController::class, 'index'])->middleware('permission:parametres.lire');
        Route::put('/parametres', [ParametreController::class, 'updateBulk'])->middleware('permission:parametres.gerer');
        Route::put('/parametres/{cle}', [ParametreController::class, 'update'])->middleware('permission:parametres.gerer');
        Route::get('/journal-actions', [JournalActionController::class, 'index'])->middleware('permission:journal.lire');

        // Catégories & Produits
        Route::get('/categories', [CategorieController::class, 'index'])->middleware('permission:categories.lire');
        Route::post('/categories', [CategorieController::class, 'store'])->middleware('permission:categories.gerer');
        Route::put('/categories/{categorie}', [CategorieController::class, 'update'])->middleware('permission:categories.gerer');

        Route::get('/produits', [ProduitController::class, 'index'])->middleware('permission:produits.lire');
        Route::post('/produits', [ProduitController::class, 'store'])->middleware('permission:produits.creer');
        Route::get('/produits/{produit}', [ProduitController::class, 'show'])->middleware('permission:produits.lire');
        Route::put('/produits/{produit}', [ProduitController::class, 'update'])->middleware('permission:produits.modifier');
        Route::patch('/produits/{produit}/desactiver', [ProduitController::class, 'desactiver'])->middleware('permission:produits.desactiver');
        Route::patch('/produits/{produit}/toggle', [ProduitController::class, 'desactiver'])->middleware('permission:produits.desactiver');

        // Stocks & Mouvements (alias /stock/* pour le front)
        Route::get('/stocks', [StockController::class, 'index'])->middleware('permission:stock.lire');
        Route::get('/stocks/alertes', [StockController::class, 'alertes'])->middleware('permission:stock.lire');
        Route::get('/stock/alertes', [StockController::class, 'alertes'])->middleware('permission:stock.lire');
        Route::get('/stocks/ruptures', [StockController::class, 'ruptures'])->middleware('permission:stock.lire');
        Route::get('/mouvements-stock', [MouvementStockController::class, 'index'])->middleware('permission:stock.lire');
        Route::post('/mouvements-stock', [MouvementStockController::class, 'store'])->middleware('permission:stock.mouvements');
        Route::get('/stock/mouvements', [MouvementStockController::class, 'index'])->middleware('permission:stock.lire');
        Route::post('/stock/mouvements', [MouvementStockController::class, 'store'])->middleware('permission:stock.mouvements');

        // Ventes & Paiements
        Route::get('/ventes', [VenteController::class, 'index'])->middleware('permission:ventes.lire');
        Route::post('/ventes', [VenteController::class, 'store'])->middleware('permission:ventes.creer');
        Route::get('/ventes/{vente}', [VenteController::class, 'show'])->middleware('permission:ventes.lire');
        Route::post('/ventes/{vente}/annuler', [VenteController::class, 'annuler'])->middleware('permission:ventes.annuler');
        Route::post('/ventes/{vente}/paiements', [PaiementController::class, 'store'])->middleware('permission:paiements.creer');

        // Remises
        Route::get('/remises', [RemiseController::class, 'index'])->middleware('permission:remises.lire');
        Route::post('/remises', [RemiseController::class, 'store'])->middleware('permission:remises.demander');
        Route::get('/remises/{remise}', [RemiseController::class, 'show'])->middleware('permission:remises.lire');
        Route::post('/remises/{remise}/approuver', [RemiseController::class, 'approuver'])->middleware('permission:remises.approuver');
        Route::post('/remises/{remise}/refuser', [RemiseController::class, 'refuser'])->middleware('permission:remises.refuser');

        // Clients & Classement
        Route::get('/clients/classement', [ClientController::class, 'classement'])->middleware('permission:clients.classement');
        Route::get('/clients/top10', [ClientController::class, 'classement'])->middleware('permission:clients.classement');
        Route::get('/clients', [ClientController::class, 'index'])->middleware('permission:clients.lire');
        Route::post('/clients', [ClientController::class, 'store'])->middleware('permission:clients.creer');
        Route::get('/clients/{client}', [ClientController::class, 'show'])->middleware('permission:clients.lire');
        Route::put('/clients/{client}', [ClientController::class, 'update'])->middleware('permission:clients.modifier');
        Route::patch('/clients/{client}/desactiver', [ClientController::class, 'desactiver'])->middleware('permission:clients.desactiver');
        Route::get('/clients/{client}/historique', [ClientController::class, 'historique'])->middleware('permission:clients.lire');
        Route::get('/clients/{client}/dettes', [ClientController::class, 'dettes'])->middleware('permission:clients.dettes');

        // Devis & Réservations
        Route::get('/devis', [DevisController::class, 'index'])->middleware('permission:devis.lire');
        Route::post('/devis', [DevisController::class, 'store'])->middleware('permission:devis.creer');
        Route::get('/devis/{devi}', [DevisController::class, 'show'])->middleware('permission:devis.lire');
        Route::put('/devis/{devi}', [DevisController::class, 'update'])->middleware('permission:devis.modifier');
        Route::post('/devis/{devi}/valider', [DevisController::class, 'valider'])->middleware('permission:devis.creer');
        Route::post('/devis/{devi}/convertir', [DevisController::class, 'convertir'])->middleware('permission:devis.convertir');

        Route::get('/reservations', [ReservationController::class, 'index'])->middleware('permission:reservations.lire');
        Route::post('/reservations', [ReservationController::class, 'store'])->middleware('permission:reservations.creer');
        Route::get('/reservations/{reservation}', [ReservationController::class, 'show'])->middleware('permission:reservations.lire');
        Route::post('/reservations/{reservation}/liberer', [ReservationController::class, 'liberer'])->middleware('permission:reservations.liberer');
        Route::post('/reservations/{reservation}/honorer', [ReservationController::class, 'honorer'])->middleware('permission:ventes.creer');

        // Fournisseurs & Commandes
        Route::get('/fournisseurs', [FournisseurController::class, 'index'])->middleware('permission:fournisseurs.lire');
        Route::post('/fournisseurs', [FournisseurController::class, 'store'])->middleware('permission:fournisseurs.creer');
        Route::put('/fournisseurs/{fournisseur}', [FournisseurController::class, 'update'])->middleware('permission:fournisseurs.modifier');

        Route::get('/commandes', [CommandeController::class, 'index'])->middleware('permission:commandes.lire');
        Route::post('/commandes', [CommandeController::class, 'store'])->middleware('permission:commandes.creer');
        Route::get('/commandes/{commande}', [CommandeController::class, 'show'])->middleware('permission:commandes.lire');
        Route::post('/commandes/{commande}/receptions', [CommandeController::class, 'receptionner'])->middleware('permission:commandes.receptionner');
        Route::post('/commandes/{commande}/reception', [CommandeController::class, 'receptionner'])->middleware('permission:commandes.receptionner');

        // Pertes & Retours
        Route::post('/pertes', [PerteController::class, 'store'])->middleware('permission:stock.pertes');
        Route::get('/retours', [RetourController::class, 'index'])->middleware('permission:retours.lire');
        Route::post('/retours', [RetourController::class, 'store'])->middleware('permission:retours.creer');
        Route::get('/pertes-retours', [RetourController::class, 'index'])->middleware('permission:retours.lire');
        Route::post('/pertes-retours', [RetourController::class, 'pertesRetoursStore'])->middleware('permission:stock.pertes');

        // Transferts
        Route::get('/transferts', [TransfertController::class, 'index'])->middleware('permission:transferts.lire');
        Route::post('/transferts', [TransfertController::class, 'store'])->middleware('permission:transferts.creer');
        Route::get('/transferts/{transfert}', [TransfertController::class, 'show'])->middleware('permission:transferts.lire');
        Route::post('/transferts/{transfert}/valider', [TransfertController::class, 'valider'])->middleware('permission:transferts.valider');
        Route::post('/transferts/{transfert}/annuler', [TransfertController::class, 'annuler'])->middleware('permission:transferts.annuler');

        // Dépenses & Clôtures
        Route::get('/depenses', [DepenseController::class, 'index'])->middleware('permission:depenses.lire');
        Route::post('/depenses', [DepenseController::class, 'store'])->middleware('permission:depenses.creer');

        Route::get('/clotures/prevision', [ClotureController::class, 'prevision'])->middleware('permission:clotures.lire');
        Route::get('/clotures', [ClotureController::class, 'index'])->middleware('permission:clotures.lire');
        Route::post('/clotures', [ClotureController::class, 'store'])->middleware('permission:clotures.creer');
        Route::get('/clotures/{cloture}', [ClotureController::class, 'show'])->middleware('permission:clotures.lire');
        Route::get('/clotures/{cloture}/pdf', [ClotureController::class, 'pdf'])->middleware('permission:clotures.lire');

        // Livraisons (alias /livraisons pour le front)
        Route::get('/bons-livraison', [BonLivraisonController::class, 'index'])->middleware('permission:livraisons.lire');
        Route::post('/bons-livraison', [BonLivraisonController::class, 'store'])->middleware('permission:livraisons.creer');
        Route::patch('/bons-livraison/{bonLivraison}/statut', [BonLivraisonController::class, 'updateStatut'])->middleware('permission:livraisons.statut');
        Route::get('/livraisons', [BonLivraisonController::class, 'index'])->middleware('permission:livraisons.lire');
        Route::post('/livraisons', [BonLivraisonController::class, 'store'])->middleware('permission:livraisons.creer');
        Route::patch('/livraisons/{bonLivraison}/statut', [BonLivraisonController::class, 'updateStatut'])->middleware('permission:livraisons.statut');

        // Tableaux de bord, Documents PDF & Sync
        Route::get('/dashboard', [DashboardController::class, 'index'])->middleware('permission:dashboard.agence');
        Route::get('/dashboard/direction', [DashboardController::class, 'direction'])->middleware('permission:dashboard.direction');
        Route::get('/dashboard/agence', [DashboardController::class, 'agence'])->middleware('permission:dashboard.agence');
        Route::get('/documents/{type}/{id}', [DocumentController::class, 'show'])->middleware('permission:documents.lire');
        Route::post('/sync', [SyncController::class, 'store'])->middleware('permission:sync.executer');
    });
};

Route::group([], $registerApiRoutes);
Route::prefix('v1')->group($registerApiRoutes);
