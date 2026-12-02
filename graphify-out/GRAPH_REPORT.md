# Graph Report - Quicallerie-backend-  (2026-12-02)

## Corpus Check
- 151 files · ~149,118 words
- Verdict: corpus is large enough that graph structure adds value.
- Unclassified: 6 file(s) not represented in the graph (top: (none) 2, .example 1, .phar 1)

## Summary
- 1318 nodes · 2607 edges · 122 communities (68 shown, 54 thin omitted)
- Extraction: 97% EXTRACTED · 3% INFERRED · 0% AMBIGUOUS · INFERRED: 87 edges (avg confidence: 0.85)
- Token cost: 0 input · 0 output

## Graph Freshness
- Built from commit: `a00a748b`
- Run `git rev-parse HEAD` and compare to check if the graph is stale.
- Run `graphify update .` after code changes (no API cost).

## Community Hubs (Navigation)
- Installer
- App\Http\Controllers\Api\AuthController
- composer.json
- Illuminate\Support\Facades\Schema
- Role
- UtilisateurTest
- StoreUtilisateurRequest
- StockService
- app.php
- spacing
- Illuminate\Http\Request
- Vente
- Illuminate\Http\JsonResponse
- User
- Commande
- Illuminate\Http\Resources\Json\JsonResource
- AgenceController.php
- DashboardService
- PdfService
- App\Models\Concerns\FiltreParAgence
- App\Http\Controllers\Controller
- Illuminate\Foundation\Http\FormRequest
- MetierException
- Devis
- ProduitController.php
- UtilisateurController.php
- Illuminate\Database\Eloquent\Model
- TransfertStock
- UserFactory.php
- borderRadius
- Remise
- businessRules
- Stock
- JournalActionController.php
- tokens.json_design_tokens_antigravity.json
- lineHeight
- api.php
- Illuminate\Database\Schema\Blueprint
- receipt
- fontWeight
- boxShadow
- RetourService
- TestCase
- Reservation
- Produit
- SyncService
- Agence
- DevisReservationFournisseurTest
- brand
- AgenceTest
- BonLivraisonController.php
- Illuminate\Database\Migrations\Migration
- surface
- FournisseurController.php
- AuthTest
- BonLivraison
- Retour
- CategorieController.php
- UpdateProduitRequest
- StoreProduitRequest
- 2026_11_21_170249_create_cache_table.php
- 2026_12_01_000001_create_categories_and_produits_tables.php
- 2026_12_01_000005_create_devis_tables.php
- 2026_12_01_000006_create_reservations_tables.php
- 2026_12_01_000007_create_ventes_and_lignes_vente_tables.php
- 2026_12_01_000013_create_depenses_and_clotures_caisse_tables.php
- default
- btp
- ClientCreditRemiseTest.php
- Paiement
- 2026_11_18_000002_create_permissions_table.php
- 2026_11_18_000004_create_agences_table.php
- 2026_11_18_000006_create_parametres_table.php
- 2026_11_18_000007_create_journal_actions_table.php
- 2026_12_01_000002_create_stocks_table.php
- 2026_12_01_000003_create_clients_table.php
- 2026_12_01_000004_create_remises_table.php
- 2026_12_01_000008_create_paiements_table.php
- 2026_12_01_000010_create_transferts_stock_table.php
- 2026_12_01_000011_create_retours_table.php
- 2026_12_01_000012_create_mouvements_stock_table.php
- 2026_12_01_000014_create_bons_livraison_table.php
- 2xl
- accent
- accentLight
- lg
- sm
- xl
- xs
- primary
- bright
- celtiis
- danger
- dangerBorder
- dangerLight
- info
- infoLight
- moov
- mtn
- success
- successBorder
- successDark
- successLight
- warning
- warningDark
- warningLight
- containerHighest
- containerLow
- containerLowest
- dim
- paper
- stamp

## God Nodes (most connected - your core abstractions)
1. `User` - 109 edges
2. `MetierException` - 65 edges
3. `Vente` - 37 edges
4. `Agence` - 27 edges
5. `StockService` - 26 edges
6. `TestCase` - 24 edges
7. `Client` - 23 edges
8. `Installer` - 23 edges
9. `Stock` - 21 edges
10. `Devis` - 20 edges

## Surprising Connections (you probably didn't know these)
- `{closure#3}()` --references--> `MetierException`  [EXTRACTED]
  bootstrap/app.php → app/Exceptions/MetierException.php
- `ClientCreditRemiseTest` --references--> `Agence`  [EXTRACTED]
  tests/Feature/ClientCreditRemiseTest.php → app/Models/Agence.php
- `DevisReservationFournisseurTest` --references--> `Agence`  [EXTRACTED]
  tests/Feature/DevisReservationFournisseurTest.php → app/Models/Agence.php
- `Phase3WorkflowTest` --references--> `Agence`  [EXTRACTED]
  tests/Feature/Phase3WorkflowTest.php → app/Models/Agence.php
- `UtilisateurTest` --references--> `Agence`  [EXTRACTED]
  tests/Feature/UtilisateurTest.php → app/Models/Agence.php

## Import Cycles
- None detected.

## Communities (122 total, 54 thin omitted)

### Community 0 - "Installer"
Cohesion: 0.08
Nodes (21): checkParams(), checkPlatform(), displayHelp(), ErrorHandler, getHomeDir(), getIniMessage(), getOptValue(), getPlatformIssues() (+13 more)

### Community 2 - "composer.json"
Cohesion: 0.05
Nodes (40): pestphp/pest-plugin, php-http/discovery, autoload, autoload-dev, psr-4, psr-4, config, allow-plugins (+32 more)

### Community 4 - "Role"
Cohesion: 0.06
Nodes (12): Parametre, Permission, Role, AdminSeeder, AgenceSeeder, CategorieSeeder, DatabaseSeeder, ParametresSeeder (+4 more)

### Community 6 - "StoreUtilisateurRequest"
Cohesion: 0.21
Nodes (4): {closure#1}(), StoreUtilisateurRequest, {closure#1}(), UpdateUtilisateurRequest

### Community 8 - "StockService"
Cohesion: 0.07
Nodes (11): ExpirerReservationsCommand, MouvementStockController, VenteController, ReservationService, {closure#1}(), {closure#2}(), {closure#3}(), {closure#4}() (+3 more)

### Community 9 - "app.php"
Cohesion: 0.21
Nodes (5): CheckPermission, EnsureCompteActif, {closure#1}(), {closure#2}(), {closure#3}()

### Community 10 - "spacing"
Cohesion: 0.06
Nodes (35): type, value, type, value, type, value, type, value (+27 more)

### Community 16 - "Illuminate\Http\Request"
Cohesion: 0.10
Nodes (5): DevisController, ReservationController, StockController, TransfertController, VenteResource

### Community 17 - "Vente"
Cohesion: 0.09
Nodes (8): Vente, {closure#1}(), {closure#1}(), {closure#3}(), {closure#1}(), NumeroService, {closure#2}(), {closure#1}()

### Community 18 - "Illuminate\Http\JsonResponse"
Cohesion: 0.13
Nodes (4): ClientController, PaiementController, Client, CreditService

### Community 20 - "Commande"
Cohesion: 0.10
Nodes (7): {closure#3}(), CommandeController, Commande, LigneCommande, {closure#2}(), {closure#3}(), ReceptionService

### Community 21 - "Illuminate\Http\Resources\Json\JsonResource"
Cohesion: 0.09
Nodes (3): UtilisateurController, StockResource, UtilisateurResource

### Community 22 - "AgenceController.php"
Cohesion: 0.12
Nodes (7): AgenceController, {closure#4}(), {closure#5}(), {closure#6}(), StoreAgenceRequest, UpdateAgenceRequest, AgenceResource

### Community 24 - "PdfService"
Cohesion: 0.18
Nodes (4): ClotureController, DocumentController, ClotureService, PdfService

### Community 25 - "App\Models\Concerns\FiltreParAgence"
Cohesion: 0.13
Nodes (5): ClotureCaisse, FiltreParAgence, HasUuid, Depense, MouvementStock

### Community 26 - "App\Http\Controllers\Controller"
Cohesion: 0.13
Nodes (5): DepenseController, {closure#1}(), ParametreController, SyncController, Controller

### Community 27 - "Illuminate\Foundation\Http\FormRequest"
Cohesion: 0.12
Nodes (4): LoginRequest, StoreUserRequest, StoreVenteRequest, UpdateUserRequest

### Community 28 - "MetierException"
Cohesion: 0.17
Nodes (7): MetierException, {closure#7}(), {closure#1}(), {closure#1}(), {closure#1}(), {closure#2}(), {closure#2}()

### Community 29 - "Devis"
Cohesion: 0.16
Nodes (4): Devis, {closure#1}(), {closure#2}(), DevisService

### Community 30 - "ProduitController.php"
Cohesion: 0.14
Nodes (3): {closure#9}(), ProduitController, ProduitResource

### Community 31 - "UtilisateurController.php"
Cohesion: 0.16
Nodes (8): {closure#4}(), {closure#5}(), {closure#7}(), {closure#8}(), JournalService, {closure#1}(), {closure#2}(), {closure#3}()

### Community 32 - "Illuminate\Database\Eloquent\Model"
Cohesion: 0.15
Nodes (4): Category, LigneDevis, LigneReservation, LigneVente

### Community 35 - "borderRadius"
Cohesion: 0.12
Nodes (18): type, value, type, value, type, value, borderRadius, 3xl (+10 more)

### Community 36 - "Remise"
Cohesion: 0.15
Nodes (3): RemiseController, Remise, RemiseService

### Community 37 - "businessRules"
Cohesion: 0.12
Nodes (17): businessRules, country, currency, dateFormat, discounts, invoiceStandard, offlineSync, reservationDurationDays (+9 more)

### Community 38 - "Stock"
Cohesion: 0.15
Nodes (5): {closure#6}(), {closure#7}(), Stock, {closure#10}(), {closure#8}()

### Community 40 - "tokens.json_design_tokens_antigravity.json"
Cohesion: 0.13
Nodes (14): description, mono, sans, description, type, value, name, description (+6 more)

### Community 42 - "lineHeight"
Cohesion: 0.15
Nodes (14): normal, normal, relaxed, snug, tight, type, value, type (+6 more)

### Community 44 - "Illuminate\Database\Schema\Blueprint"
Cohesion: 0.23
Nodes (6): {closure#1}(), {closure#2}(), {closure#1}(), {closure#2}(), {closure#3}(), {closure#4}()

### Community 45 - "receipt"
Cohesion: 0.15
Nodes (13): description, type, value, receipt, description, type, value, bg (+5 more)

### Community 46 - "fontWeight"
Cohesion: 0.15
Nodes (13): type, value, type, value, bold, extrabold, medium, semibold (+5 more)

### Community 47 - "boxShadow"
Cohesion: 0.15
Nodes (13): boxShadow, card, elevated, modal, thermal, type, value, type (+5 more)

### Community 48 - "RetourService"
Cohesion: 0.23
Nodes (3): PerteController, RetourController, RetourService

### Community 49 - "TestCase"
Cohesion: 0.23
Nodes (3): RoleTest, TestCase, ScoreFideliteTest

### Community 55 - "brand"
Cohesion: 0.20
Nodes (10): description, type, value, accentHover, secondary, color, brand, description (+2 more)

### Community 59 - "surface"
Cohesion: 0.22
Nodes (9): surface, description, type, value, description, type, value, container (+1 more)

### Community 73 - "default"
Cohesion: 0.50
Nodes (5): default, description, type, value, default

### Community 74 - "btp"
Cohesion: 0.40
Nodes (5): dangerDark, btp, description, type, value

### Community 89 - "2xl"
Cohesion: 0.67
Nodes (4): type, value, 2xl, 2xl

### Community 90 - "accent"
Cohesion: 0.50
Nodes (4): description, type, value, accent

### Community 91 - "accentLight"
Cohesion: 0.50
Nodes (4): description, type, value, accentLight

### Community 92 - "lg"
Cohesion: 0.67
Nodes (4): lg, lg, type, value

### Community 93 - "sm"
Cohesion: 0.67
Nodes (4): sm, sm, type, value

### Community 94 - "xl"
Cohesion: 0.67
Nodes (4): xl, xl, type, value

### Community 95 - "xs"
Cohesion: 0.67
Nodes (4): xs, xs, type, value

### Community 96 - "primary"
Cohesion: 0.50
Nodes (4): primary, description, type, value

### Community 97 - "bright"
Cohesion: 0.50
Nodes (4): description, type, value, bright

### Community 98 - "celtiis"
Cohesion: 0.50
Nodes (4): celtiis, description, type, value

### Community 99 - "danger"
Cohesion: 0.50
Nodes (4): danger, description, type, value

### Community 100 - "dangerBorder"
Cohesion: 0.50
Nodes (4): dangerBorder, description, type, value

### Community 101 - "dangerLight"
Cohesion: 0.50
Nodes (4): dangerLight, description, type, value

### Community 102 - "info"
Cohesion: 0.50
Nodes (4): info, description, type, value

### Community 103 - "infoLight"
Cohesion: 0.50
Nodes (4): infoLight, description, type, value

### Community 104 - "moov"
Cohesion: 0.50
Nodes (4): moov, description, type, value

### Community 105 - "mtn"
Cohesion: 0.50
Nodes (4): mtn, description, type, value

### Community 106 - "success"
Cohesion: 0.50
Nodes (4): success, description, type, value

### Community 107 - "successBorder"
Cohesion: 0.50
Nodes (4): successBorder, description, type, value

### Community 108 - "successDark"
Cohesion: 0.50
Nodes (4): successDark, description, type, value

### Community 109 - "successLight"
Cohesion: 0.50
Nodes (4): successLight, description, type, value

### Community 110 - "warning"
Cohesion: 0.50
Nodes (4): warning, description, type, value

### Community 111 - "warningDark"
Cohesion: 0.50
Nodes (4): warningDark, description, type, value

### Community 112 - "warningLight"
Cohesion: 0.50
Nodes (4): warningLight, description, type, value

### Community 113 - "containerHighest"
Cohesion: 0.50
Nodes (4): description, type, value, containerHighest

### Community 114 - "containerLow"
Cohesion: 0.50
Nodes (4): description, type, value, containerLow

### Community 115 - "containerLowest"
Cohesion: 0.50
Nodes (4): description, type, value, containerLowest

### Community 116 - "dim"
Cohesion: 0.50
Nodes (4): description, type, value, dim

### Community 117 - "paper"
Cohesion: 0.50
Nodes (4): description, type, value, paper

### Community 118 - "stamp"
Cohesion: 0.50
Nodes (4): stamp, description, type, value

## Knowledge Gaps
- **54 thin communities (<3 nodes) omitted from report** — run `graphify query` to explore isolated nodes.

## Suggested Questions
_Questions this graph is uniquely positioned to answer:_

- **Why does `User` connect `User` to `App\Http\Controllers\Api\AuthController`, `Role`, `UtilisateurTest`, `StoreUtilisateurRequest`, `User.php`, `Vente`, `Commande`, `Illuminate\Http\Resources\Json\JsonResource`, `DashboardService`, `PdfService`, `App\Models\Concerns\FiltreParAgence`, `MetierException`, `Devis`, `UtilisateurController.php`, `Illuminate\Database\Eloquent\Model`, `TransfertStock`, `UserFactory.php`, `DashboardService.php`, `TestCase`, `Produit`, `SyncService`, `Agence`, `DevisReservationFournisseurTest`, `AgenceTest`, `AuthTest`, `BonLivraison`, `ClientCreditRemiseTest.php`?**
  _High betweenness centrality (0.147) - this node is a cross-community bridge._
- **Should `Installer` be split into smaller, more focused modules?**
  _Cohesion score 0.08116883116883117 - nodes in this community are weakly interconnected._
- **Why does `Vente` connect `Vente` to `Illuminate\Database\Eloquent\Model`, `StockService`, `DashboardService.php`, `Illuminate\Http\Request`, `TestCase`, `Illuminate\Http\JsonResponse`, `User`, `SyncService`, `DashboardService`, `App\Models\Concerns\FiltreParAgence`, `Devis`, `BonLivraison`?**
  _High betweenness centrality (0.042) - this node is a cross-community bridge._
- **Should `composer.json` be split into smaller, more focused modules?**
  _Cohesion score 0.04878048780487805 - nodes in this community are weakly interconnected._
- **Why does `MetierException` connect `MetierException` to `TransfertStock`, `StockService`, `app.php`, `Vente`, `User`, `Commande`, `SyncService`, `PdfService`, `App\Http\Controllers\Controller`, `Devis`, `BonLivraison`, `UtilisateurController.php`?**
  _High betweenness centrality (0.033) - this node is a cross-community bridge._
- **Should `Role` be split into smaller, more focused modules?**
  _Cohesion score 0.05697278911564626 - nodes in this community are weakly interconnected._
- **Should `StockService` be split into smaller, more focused modules?**
  _Cohesion score 0.06659619450317125 - nodes in this community are weakly interconnected._