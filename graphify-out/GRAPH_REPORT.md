# Graph Report - Quicallerie-backend-  (2026-12-04)

## Corpus Check
- 158 files · ~150,136 words
- Verdict: corpus is large enough that graph structure adds value.
- Unclassified: 9 file(s) not represented in the graph (top: (none) 4, .example 1, .phar 1)

## Summary
- 1368 nodes · 2686 edges · 136 communities (72 shown, 64 thin omitted)
- Extraction: 97% EXTRACTED · 3% INFERRED · 0% AMBIGUOUS · INFERRED: 93 edges (avg confidence: 0.85)
- Token cost: 0 input · 0 output

## Graph Freshness
- Built from commit: `6590406e`
- Run `git rev-parse HEAD` and compare to check if the graph is stale.
- Run `graphify update .` after code changes (no API cost).

## Community Hubs (Navigation)
- Installer
- Devis
- composer.json
- Illuminate\Support\Facades\Schema
- Role
- UtilisateurTest
- StoreUtilisateurRequest
- App\Models\User
- ReservationService
- app.php
- spacing
- Illuminate\Http\JsonResponse
- Vente
- App\Http\Controllers\Api\ClientController
- User
- ReceptionService.php
- Illuminate\Http\Resources\Json\JsonResource
- AgenceController.php
- DashboardService
- PdfService
- Client
- App\Http\Controllers\Controller
- Illuminate\Foundation\Http\FormRequest
- MetierException
- DevisService
- Produit
- UtilisateurController.php
- Illuminate\Database\Eloquent\Model
- TransfertStock
- UserFactory.php
- borderRadius
- App\Http\Controllers\Api\CategorieController
- businessRules
- Stock
- JournalActionController.php
- tokens.json_design_tokens_antigravity.json
- Illuminate\Http\Request
- Stock
- Illuminate\Database\Schema\Blueprint
- receipt
- fontWeight
- boxShadow
- Commande
- TestCase
- Reservation
- StockService
- Agence
- DevisReservationFournisseurTest
- brand
- BonLivraison
- BonLivraisonController.php
- Illuminate\Database\Migrations\Migration
- surface
- FournisseurController.php
- AuthTest
- Remise
- App\Models\Concerns\FiltreParAgence
- app
- UpdateProduitRequest
- App\Services\PdfService
- RetourController
- 2026_12_01_000001_create_categories_and_produits_tables.php
- 2026_12_01_000005_create_devis_tables.php
- 2026_12_01_000006_create_reservations_tables.php
- 2026_12_01_000007_create_ventes_and_lignes_vente_tables.php
- 2026_12_01_000013_create_depenses_and_clotures_caisse_tables.php
- CreateAdminCommandTest
- btp
- ParametreController.php
- CreateAdmin.php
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
- App\Http\Controllers\Api\VenteController
- StockService.php
- accent
- accentLight
- StoreProduitRequest
- UpdateUserRequest
- JournalAction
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
- 2026_11_21_170249_create_cache_table.php
- DashboardController
- default
- currency
- 2026_12_01_000014_create_bons_livraison_table.php
- entrypoint.sh
- 3xl
- lg
- sm
- xl
- xs
- md

## God Nodes (most connected - your core abstractions)
1. `User` - 100 edges
2. `MetierException` - 65 edges
3. `Vente` - 37 edges
4. `StockService` - 26 edges
5. `Agence` - 24 edges
6. `Installer` - 23 edges
7. `Client` - 23 edges
8. `Stock` - 21 edges
9. `Devis` - 20 edges
10. `Produit` - 20 edges

## Surprising Connections (you probably didn't know these)
- `DevisReservationFournisseurTest` --references--> `Client`  [EXTRACTED]
  tests/Feature/DevisReservationFournisseurTest.php → app/Models/Client.php
- `AgenceTest` --references--> `User`  [EXTRACTED]
  tests/Feature/AgenceTest.php → app/Models/User.php
- `CatalogueStockVenteTest` --references--> `User`  [EXTRACTED]
  tests/Feature/CatalogueStockVenteTest.php → app/Models/User.php
- `ClientCreditRemiseTest` --references--> `User`  [EXTRACTED]
  tests/Feature/ClientCreditRemiseTest.php → app/Models/User.php
- `DevisReservationFournisseurTest` --references--> `User`  [EXTRACTED]
  tests/Feature/DevisReservationFournisseurTest.php → app/Models/User.php

## Import Cycles
- None detected.

## Communities (136 total, 64 thin omitted)

### Community 0 - "Installer"
Cohesion: 0.08
Nodes (21): checkParams(), checkPlatform(), displayHelp(), ErrorHandler, getHomeDir(), getIniMessage(), getOptValue(), getPlatformIssues() (+13 more)

### Community 2 - "composer.json"
Cohesion: 0.05
Nodes (40): pestphp/pest-plugin, php-http/discovery, autoload, autoload-dev, psr-4, psr-4, config, allow-plugins (+32 more)

### Community 4 - "Role"
Cohesion: 0.07
Nodes (10): Parametre, Permission, AgenceSeeder, CategorieSeeder, DatabaseSeeder, ParametresSeeder, PermissionSeeder, RolePermissionSeeder (+2 more)

### Community 6 - "StoreUtilisateurRequest"
Cohesion: 0.14
Nodes (5): {closure#1}(), StoreUtilisateurRequest, {closure#1}(), UpdateUtilisateurRequest, Role

### Community 9 - "app.php"
Cohesion: 0.21
Nodes (5): CheckPermission, EnsureCompteActif, {closure#1}(), {closure#2}(), {closure#3}()

### Community 10 - "spacing"
Cohesion: 0.06
Nodes (35): type, value, type, value, type, value, type, value (+27 more)

### Community 17 - "Vente"
Cohesion: 0.11
Nodes (3): Vente, {closure#1}(), {closure#3}()

### Community 19 - "User"
Cohesion: 0.10
Nodes (3): FiltreParAgence, User, UserPolicy

### Community 20 - "ReceptionService.php"
Cohesion: 0.20
Nodes (5): LigneCommande, {closure#1}(), {closure#2}(), {closure#3}(), ReceptionService

### Community 21 - "Illuminate\Http\Resources\Json\JsonResource"
Cohesion: 0.11
Nodes (3): AuthController, StockResource, UserResource

### Community 22 - "AgenceController.php"
Cohesion: 0.12
Nodes (7): AgenceController, {closure#4}(), {closure#5}(), {closure#6}(), StoreAgenceRequest, UpdateAgenceRequest, AgenceResource

### Community 25 - "Client"
Cohesion: 0.14
Nodes (4): Client, HasUuid, Depense, Paiement

### Community 26 - "App\Http\Controllers\Controller"
Cohesion: 0.17
Nodes (3): DepenseController, SyncController, Controller

### Community 27 - "Illuminate\Foundation\Http\FormRequest"
Cohesion: 0.16
Nodes (3): LoginRequest, StoreUserRequest, StoreVenteRequest

### Community 28 - "MetierException"
Cohesion: 0.11
Nodes (12): MetierException, {closure#1}(), {closure#1}(), NumeroService, {closure#1}(), {closure#2}(), {closure#3}(), {closure#2}() (+4 more)

### Community 29 - "DevisService"
Cohesion: 0.29
Nodes (3): {closure#1}(), {closure#2}(), DevisService

### Community 30 - "Produit"
Cohesion: 0.17
Nodes (4): {closure#9}(), ProduitController, ProduitResource, Produit

### Community 31 - "UtilisateurController.php"
Cohesion: 0.20
Nodes (4): {closure#4}(), {closure#5}(), {closure#7}(), {closure#8}()

### Community 32 - "Illuminate\Database\Eloquent\Model"
Cohesion: 0.14
Nodes (4): Fournisseur, LigneDevis, LigneReservation, LigneVente

### Community 33 - "TransfertStock"
Cohesion: 0.13
Nodes (3): TransfertController, TransfertStock, TransfertService

### Community 35 - "borderRadius"
Cohesion: 0.14
Nodes (15): type, value, type, value, type, value, borderRadius, 2xl (+7 more)

### Community 37 - "businessRules"
Cohesion: 0.17
Nodes (12): businessRules, country, dateFormat, discounts, invoiceStandard, offlineSync, reservationDurationDays, cashierMaxPercent (+4 more)

### Community 40 - "tokens.json_design_tokens_antigravity.json"
Cohesion: 0.13
Nodes (14): description, mono, sans, description, type, value, name, description (+6 more)

### Community 41 - "Illuminate\Http\Request"
Cohesion: 0.12
Nodes (5): CommandeController, RemiseController, StockController, UtilisateurController, UtilisateurResource

### Community 42 - "Stock"
Cohesion: 0.19
Nodes (3): {closure#6}(), {closure#7}(), Stock

### Community 44 - "Illuminate\Database\Schema\Blueprint"
Cohesion: 0.23
Nodes (6): {closure#1}(), {closure#2}(), {closure#1}(), {closure#2}(), {closure#3}(), {closure#4}()

### Community 45 - "receipt"
Cohesion: 0.15
Nodes (13): description, type, value, receipt, description, type, value, bg (+5 more)

### Community 46 - "fontWeight"
Cohesion: 0.08
Nodes (27): type, value, type, value, bold, extrabold, medium, normal (+19 more)

### Community 47 - "boxShadow"
Cohesion: 0.15
Nodes (13): boxShadow, card, elevated, modal, thermal, type, value, type (+5 more)

### Community 49 - "TestCase"
Cohesion: 0.14
Nodes (4): AgenceTest, RoleTest, TestCase, ScoreFideliteTest

### Community 52 - "StockService"
Cohesion: 0.13
Nodes (7): MouvementStockController, PerteController, {closure#1}(), RetourService, StockService, SyncService, VenteService

### Community 53 - "Agence"
Cohesion: 0.13
Nodes (4): Agence, Category, CatalogueStockVenteTest, ClientCreditRemiseTest

### Community 55 - "brand"
Cohesion: 0.20
Nodes (10): description, type, value, accentHover, secondary, color, brand, description (+2 more)

### Community 59 - "surface"
Cohesion: 0.22
Nodes (9): surface, description, type, value, description, type, value, container (+1 more)

### Community 64 - "app"
Cohesion: 0.12
Nodes (16): build, container_name, env_file, environment, ports, volumes, APP_SEED, build (+8 more)

### Community 66 - "App\Services\PdfService"
Cohesion: 0.17
Nodes (3): ClotureController, ClotureCaisse, ClotureService

### Community 74 - "btp"
Cohesion: 0.40
Nodes (5): dangerDark, btp, description, type, value

### Community 75 - "ParametreController.php"
Cohesion: 0.32
Nodes (3): {closure#1}(), {closure#2}(), ParametreController

### Community 89 - "StockService.php"
Cohesion: 0.39
Nodes (6): {closure#7}(), {closure#1}(), {closure#2}(), {closure#3}(), {closure#4}(), {closure#5}()

### Community 90 - "accent"
Cohesion: 0.50
Nodes (4): description, type, value, accent

### Community 91 - "accentLight"
Cohesion: 0.50
Nodes (4): description, type, value, accentLight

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

### Community 124 - "default"
Cohesion: 0.50
Nodes (5): default, description, type, value, default

### Community 125 - "currency"
Cohesion: 0.40
Nodes (5): currency, code, format, symbol, thousandSeparator

### Community 129 - "3xl"
Cohesion: 0.67
Nodes (4): type, value, 3xl, 3xl

### Community 130 - "lg"
Cohesion: 0.67
Nodes (4): lg, lg, type, value

### Community 131 - "sm"
Cohesion: 0.67
Nodes (4): sm, sm, type, value

### Community 132 - "xl"
Cohesion: 0.67
Nodes (4): xl, xl, type, value

### Community 133 - "xs"
Cohesion: 0.67
Nodes (4): xs, xs, type, value

### Community 134 - "md"
Cohesion: 0.67
Nodes (3): md, type, value

## Knowledge Gaps
- **64 thin communities (<3 nodes) omitted from report** — run `graphify query` to explore isolated nodes.

## Suggested Questions
_Questions this graph is uniquely positioned to answer:_

- **Why does `User` connect `User` to `Role`, `StoreUtilisateurRequest`, `App\Models\User`, `ReservationService`, `Vente`, `ReceptionService.php`, `Illuminate\Http\Resources\Json\JsonResource`, `DashboardService`, `PdfService`, `Client`, `MetierException`, `DevisService`, `Illuminate\Database\Eloquent\Model`, `TransfertStock`, `UserFactory.php`, `Stock`, `TestCase`, `StockService`, `Agence`, `DevisReservationFournisseurTest`, `BonLivraison`, `Remise`, `App\Models\Concerns\FiltreParAgence`, `App\Services\PdfService`?**
  _High betweenness centrality (0.093) - this node is a cross-community bridge._
- **Should `Installer` be split into smaller, more focused modules?**
  _Cohesion score 0.08116883116883117 - nodes in this community are weakly interconnected._
- **Why does `color` connect `brand` to `tokens.json_design_tokens_antigravity.json`, `btp`, `surface`, `receipt`?**
  _High betweenness centrality (0.032) - this node is a cross-community bridge._
- **Should `composer.json` be split into smaller, more focused modules?**
  _Cohesion score 0.04878048780487805 - nodes in this community are weakly interconnected._
- **Why does `MetierException` connect `MetierException` to `StockService.php`, `App\Services\PdfService`, `ReservationService`, `Illuminate\Http\Request`, `app.php`, `api.php`, `Vente`, `User`, `StockService`, `ReceptionService.php`, `Client`, `BonLivraison`, `PdfService`, `App\Http\Controllers\Controller`, `App\Http\Controllers\Api\MouvementStockController`, `DevisService`, `Remise`?**
  _High betweenness centrality (0.028) - this node is a cross-community bridge._
- **Should `Role` be split into smaller, more focused modules?**
  _Cohesion score 0.06666666666666667 - nodes in this community are weakly interconnected._
- **Should `StoreUtilisateurRequest` be split into smaller, more focused modules?**
  _Cohesion score 0.1437908496732026 - nodes in this community are weakly interconnected._