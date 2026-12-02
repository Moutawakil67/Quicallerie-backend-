# Graph Report - Quicallerie-backend-  (2026-12-02)

## Corpus Check
- 156 files · ~149,745 words
- Verdict: corpus is large enough that graph structure adds value.
- Unclassified: 9 file(s) not represented in the graph (top: (none) 4, .example 1, .phar 1)

## Summary
- 1358 nodes · 2673 edges · 129 communities (72 shown, 57 thin omitted)
- Extraction: 97% EXTRACTED · 3% INFERRED · 0% AMBIGUOUS · INFERRED: 93 edges (avg confidence: 0.85)
- Token cost: 0 input · 0 output

## Graph Freshness
- Built from commit: `a8349d86`
- Run `git rev-parse HEAD` and compare to check if the graph is stale.
- Run `graphify update .` after code changes (no API cost).

## Community Hubs (Navigation)
- Installer
- App\Http\Controllers\Api\AuthController
- composer.json
- 2026_11_18_000005_create_users_table.php
- Role
- UtilisateurTest
- StoreUtilisateurRequest
- App\Models\User
- ReservationService
- app.php
- spacing
- Illuminate\Http\Request
- Vente
- Illuminate\Http\JsonResponse
- User
- ReceptionService.php
- Illuminate\Http\Resources\Json\JsonResource
- AgenceController.php
- DashboardService
- PdfService
- HasUuid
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
- Illuminate\Http\JsonResponse
- businessRules
- Stock
- JournalActionController.php
- tokens.json_design_tokens_antigravity.json
- Illuminate\Http\Request
- lineHeight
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
- App\Models\Concerns\FiltreParAgence
- Retour
- app
- UpdateProduitRequest
- App\Services\PdfService
- 2026_12_01_000001_create_categories_and_produits_tables.php
- Illuminate\Support\Facades\DB
- 2026_12_01_000006_create_reservations_tables.php
- 2026_12_01_000007_create_ventes_and_lignes_vente_tables.php
- 2026_12_01_000013_create_depenses_and_clotures_caisse_tables.php
- StockService
- btp
- ParametreController.php
- UtilisateurController
- Illuminate\Support\Facades\Schema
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
- StockService.php
- accent
- accentLight
- TransfertController
- VenteService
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
- ReservationService.php
- DashboardController
- tokens.json_design_tokens_antigravity.json
- currency
- normal
- entrypoint.sh

## God Nodes (most connected - your core abstractions)
1. `User` - 101 edges
2. `MetierException` - 65 edges
3. `Vente` - 37 edges
4. `StockService` - 26 edges
5. `Agence` - 25 edges
6. `Installer` - 23 edges
7. `Client` - 23 edges
8. `Stock` - 21 edges
9. `Devis` - 20 edges
10. `TestCase` - 20 edges

## Surprising Connections (you probably didn't know these)
- `{closure#1}()` --references--> `CompteCreeMail`  [EXTRACTED]
  tests/Feature/UtilisateurTest.php → app/Mail/CompteCreeMail.php
- `DevisReservationFournisseurTest` --references--> `Client`  [EXTRACTED]
  tests/Feature/DevisReservationFournisseurTest.php → app/Models/Client.php
- `AgenceTest` --references--> `User`  [EXTRACTED]
  tests/Feature/AgenceTest.php → app/Models/User.php
- `CatalogueStockVenteTest` --references--> `User`  [EXTRACTED]
  tests/Feature/CatalogueStockVenteTest.php → app/Models/User.php
- `ClientCreditRemiseTest` --references--> `User`  [EXTRACTED]
  tests/Feature/ClientCreditRemiseTest.php → app/Models/User.php

## Import Cycles
- None detected.

## Communities (129 total, 57 thin omitted)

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

### Community 9 - "app.php"
Cohesion: 0.21
Nodes (5): CheckPermission, EnsureCompteActif, {closure#1}(), {closure#2}(), {closure#3}()

### Community 10 - "spacing"
Cohesion: 0.06
Nodes (35): type, value, type, value, type, value, type, value (+27 more)

### Community 16 - "Illuminate\Http\Request"
Cohesion: 0.12
Nodes (3): DevisController, ReservationController, VenteResource

### Community 17 - "Vente"
Cohesion: 0.11
Nodes (3): Vente, {closure#1}(), {closure#3}()

### Community 18 - "Illuminate\Http\JsonResponse"
Cohesion: 0.11
Nodes (4): ClientController, PaiementController, Client, CreditService

### Community 19 - "User"
Cohesion: 0.17
Nodes (3): User, UserPolicy, LivraisonService

### Community 20 - "ReceptionService.php"
Cohesion: 0.32
Nodes (3): LigneCommande, {closure#2}(), {closure#3}()

### Community 22 - "AgenceController.php"
Cohesion: 0.11
Nodes (8): AgenceController, {closure#4}(), {closure#5}(), {closure#6}(), StoreAgenceRequest, UpdateAgenceRequest, AgenceResource, JournalService

### Community 25 - "HasUuid"
Cohesion: 0.20
Nodes (3): HasUuid, MouvementStock, Paiement

### Community 26 - "App\Http\Controllers\Controller"
Cohesion: 0.17
Nodes (3): DepenseController, SyncController, Controller

### Community 27 - "Illuminate\Foundation\Http\FormRequest"
Cohesion: 0.12
Nodes (4): LoginRequest, StoreUserRequest, StoreVenteRequest, UpdateUserRequest

### Community 28 - "MetierException"
Cohesion: 0.12
Nodes (10): MetierException, {closure#7}(), {closure#1}(), {closure#1}(), RemiseService, {closure#1}(), {closure#1}(), {closure#2}() (+2 more)

### Community 29 - "Devis"
Cohesion: 0.16
Nodes (4): Devis, {closure#1}(), {closure#2}(), DevisService

### Community 30 - "ProduitController.php"
Cohesion: 0.11
Nodes (4): {closure#9}(), ProduitController, StoreProduitRequest, ProduitResource

### Community 31 - "UtilisateurController.php"
Cohesion: 0.17
Nodes (7): {closure#4}(), {closure#5}(), {closure#7}(), {closure#8}(), {closure#1}(), {closure#2}(), {closure#3}()

### Community 32 - "Illuminate\Database\Eloquent\Model"
Cohesion: 0.15
Nodes (4): BonLivraison, LigneDevis, LigneReservation, LigneVente

### Community 33 - "TransfertStock"
Cohesion: 0.13
Nodes (4): {closure#3}(), TransfertStock, NumeroService, TransfertService

### Community 35 - "borderRadius"
Cohesion: 0.06
Nodes (43): type, value, type, value, type, value, type, value (+35 more)

### Community 37 - "businessRules"
Cohesion: 0.17
Nodes (12): businessRules, country, dateFormat, discounts, invoiceStandard, offlineSync, reservationDurationDays, cashierMaxPercent (+4 more)

### Community 38 - "Stock"
Cohesion: 0.08
Nodes (5): {closure#6}(), {closure#7}(), Stock, {closure#10}(), {closure#8}()

### Community 40 - "tokens.json_design_tokens_antigravity.json"
Cohesion: 0.20
Nodes (10): mono, sans, description, type, value, description, type, value (+2 more)

### Community 41 - "Illuminate\Http\Request"
Cohesion: 0.18
Nodes (3): ClotureController, CommandeController, StockController

### Community 42 - "lineHeight"
Cohesion: 0.20
Nodes (10): relaxed, snug, tight, type, value, type, value, type (+2 more)

### Community 44 - "Illuminate\Database\Schema\Blueprint"
Cohesion: 0.16
Nodes (8): {closure#1}(), {closure#2}(), {closure#1}(), {closure#2}(), {closure#1}(), {closure#2}(), {closure#3}(), {closure#4}()

### Community 45 - "receipt"
Cohesion: 0.15
Nodes (13): description, type, value, receipt, description, type, value, bg (+5 more)

### Community 46 - "fontWeight"
Cohesion: 0.15
Nodes (13): type, value, type, value, bold, extrabold, medium, semibold (+5 more)

### Community 47 - "boxShadow"
Cohesion: 0.15
Nodes (13): boxShadow, card, elevated, modal, thermal, type, value, type (+5 more)

### Community 49 - "TestCase"
Cohesion: 0.23
Nodes (3): RoleTest, TestCase, ScoreFideliteTest

### Community 51 - "Produit"
Cohesion: 0.15
Nodes (3): Produit, ClientCreditRemiseTest, Phase3WorkflowTest

### Community 53 - "Agence"
Cohesion: 0.18
Nodes (3): Agence, Category, CatalogueStockVenteTest

### Community 55 - "brand"
Cohesion: 0.20
Nodes (10): description, type, value, accentHover, secondary, color, brand, description (+2 more)

### Community 59 - "surface"
Cohesion: 0.22
Nodes (9): surface, description, type, value, description, type, value, container (+1 more)

### Community 62 - "App\Models\Concerns\FiltreParAgence"
Cohesion: 0.14
Nodes (4): Commande, FiltreParAgence, Depense, Remise

### Community 64 - "app"
Cohesion: 0.12
Nodes (16): build, container_name, env_file, environment, ports, volumes, APP_SEED, build (+8 more)

### Community 66 - "App\Services\PdfService"
Cohesion: 0.19
Nodes (3): ClotureCaisse, {closure#1}(), ClotureService

### Community 69 - "Illuminate\Support\Facades\DB"
Cohesion: 0.17
Nodes (3): {closure#1}(), {closure#2}(), {closure#1}()

### Community 73 - "StockService"
Cohesion: 0.28
Nodes (3): MouvementStockController, ReceptionService, StockService

### Community 74 - "btp"
Cohesion: 0.40
Nodes (5): dangerDark, btp, description, type, value

### Community 75 - "ParametreController.php"
Cohesion: 0.32
Nodes (3): {closure#1}(), {closure#2}(), ParametreController

### Community 89 - "StockService.php"
Cohesion: 0.46
Nodes (5): {closure#1}(), {closure#2}(), {closure#3}(), {closure#4}(), {closure#5}()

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

### Community 124 - "tokens.json_design_tokens_antigravity.json"
Cohesion: 0.40
Nodes (4): description, name, $schema, version

### Community 125 - "currency"
Cohesion: 0.40
Nodes (5): currency, code, format, symbol, thousandSeparator

### Community 126 - "normal"
Cohesion: 0.67
Nodes (4): normal, normal, type, value

## Knowledge Gaps
- **57 thin communities (<3 nodes) omitted from report** — run `graphify query` to explore isolated nodes.

## Suggested Questions
_Questions this graph is uniquely positioned to answer:_

- **Why does `User` connect `User` to `App\Http\Controllers\Api\AuthController`, `Role`, `StoreUtilisateurRequest`, `App\Models\User`, `Vente`, `ReceptionService.php`, `DashboardService`, `PdfService`, `MetierException`, `Devis`, `UtilisateurController.php`, `TransfertStock`, `UserFactory.php`, `Stock`, `TestCase`, `Produit`, `SyncService`, `Agence`, `DevisReservationFournisseurTest`, `AgenceTest`, `App\Models\Concerns\FiltreParAgence`, `Retour`, `App\Services\PdfService`, `Illuminate\Database\Eloquent\Builder`, `ReservationService.php`?**
  _High betweenness centrality (0.111) - this node is a cross-community bridge._
- **Should `Installer` be split into smaller, more focused modules?**
  _Cohesion score 0.08116883116883117 - nodes in this community are weakly interconnected._
- **Why does `Agence` connect `Agence` to `Illuminate\Database\Eloquent\Model`, `UserFactory.php`, `Role`, `TestCase`, `Produit`, `AgenceController.php`, `DevisReservationFournisseurTest`, `AgenceTest`?**
  _High betweenness centrality (0.029) - this node is a cross-community bridge._
- **Should `composer.json` be split into smaller, more focused modules?**
  _Cohesion score 0.04878048780487805 - nodes in this community are weakly interconnected._
- **Why does `Vente` connect `Vente` to `Illuminate\Database\Eloquent\Model`, `App\Services\PdfService`, `Stock`, `Illuminate\Http\Request`, `TestCase`, `Illuminate\Http\JsonResponse`, `User`, `SyncService`, `App\Http\Controllers\Api\VenteController`, `HasUuid`, `ReservationService.php`, `MetierException`, `Devis`, `App\Models\Concerns\FiltreParAgence`?**
  _High betweenness centrality (0.027) - this node is a cross-community bridge._
- **Should `Role` be split into smaller, more focused modules?**
  _Cohesion score 0.05851063829787234 - nodes in this community are weakly interconnected._
- **Should `spacing` be split into smaller, more focused modules?**
  _Cohesion score 0.05714285714285714 - nodes in this community are weakly interconnected._