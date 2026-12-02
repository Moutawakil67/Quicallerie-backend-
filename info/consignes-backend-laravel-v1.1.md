# Consignes backend Laravel v1.1 — Quincaillerie Pro Bénin

**Version :** 1.1 — Décembre 2026
**Remplace :** `consignes-backend-laravel.md` (v1.0)
**Documents de référence :** `mcd-backend-v3.1.md`, `mld-backend-v1.0.md`, `avenant-cahier-v3.1.md`

---

## 1. Consignes générales

### 1.1 Stack
- Laravel (version LTS courante), PHP 8.2 ou plus récent.
- MySQL 8.0.16+ (CHECK supportés) ou PostgreSQL 14+.
- Authentification : Laravel Sanctum (tokens API).
- Génération PDF : DomPDF ou équivalent, côté serveur.

### 1.2 Données
- Montants en entiers FCFA (`BIGINT UNSIGNED`). Aucun `float` ni `decimal` pour les montants.
- Dates en UTC. Le front affiche en JJ/MM/AAAA.
- Suppression logique uniquement (R8). Les ventes, mouvements, clôtures et journal ne sont jamais supprimés.
- Toute création hors ligne accepte un `uuid` client (idempotence). Tables concernées : voir MLD, marqueur ✱.

### 1.3 API
- Préfixe : `/api/v1`.
- Réponses via API Resources. Jamais de modèle Eloquent brut.
- Pagination : `?page=&per_page=` (défaut 20, max 100).
- Filtres : `?agence_id=&statut=&date_debut=&date_fin=`.
- Codes HTTP : `200` lecture, `201` création, `204` désactivation, `401`, `403`, `404`, `409` conflit métier, `422` validation.
- Erreur :
```json
{
  "message": "Stock insuffisant pour Ciment Portland.",
  "code": "STOCK_INSUFFISANT",
  "errors": { "lignes.0.quantite": ["Disponible : 4."] }
}
```

### 1.4 Architecture
- **Controllers** : fins. Validation → service → Resource.
- **Form Requests** : toute validation d'entrée, dont prix gros ≤ prix détail (R9).
- **Services** : toute logique métier multi-tables (VenteService, StockService, RemiseService, CreditService, ReservationService, ReceptionService, TransfertService, ClotureService, ScoreFideliteService, JournalService).
- **Policies** : une par modèle sensible.
- **Scope global agence** : appliqué à toute requête d'un non-admin (R3).
- **Jobs** : génération PDF, expiration des réservations, notifications.

### 1.5 Transactions et concurrence
- Toute modification de stock dans `DB::transaction()` (R5).
- `lockForUpdate()` sur les lignes `stocks` concernées avant lecture et décrément (R4).
- Ordre de verrouillage stable (produit_id croissant puis agence_id) pour éviter les interblocages sur les transferts.
- Un échec annule tout : pas de vente partielle, pas de stock partiel.

### 1.6 Journal d'audit
- `JournalService::enregistrer($action, $entite, $entiteId, $details)` appelé pour : `vente.annuler`, `remise.approuver`, `remise.refuser`, `cloture.creer`, `transfert.valider`, `transfert.annuler`, `utilisateur.creer`, `utilisateur.changer_role`, `utilisateur.desactiver`, `reservation.liberer`, `parametre.modifier`.
- Écriture dans la même transaction que l'action journalisée.

### 1.7 Sécurité
- Mots de passe : Bcrypt ou Argon2id (`Hash::make`).
- Connexion : limitation à 5 tentatives par minute par email et IP.
- Compte désactivé : refusé (R1), et tous ses tokens révoqués à la désactivation.
- Rôle et agence jamais acceptés depuis le client pour un non-admin. Ils viennent du token.
- CORS limité au domaine du front.

### 1.8 Qualité
- Tests Feature : cas nominal, rôle refusé, autre agence, erreur métier.
- Tests Unit : calculs (montants, score, solde), transitions d'état.
- Seeders : rôles, permissions, paramètres, agences démo, catégories, un compte par rôle.
- Collection Postman versionnée par phase.
- Un commit par endpoint ou par règle.

---

## 2. Paramètres

Les valeurs suivantes sont lues depuis la table `parametres`, jamais codées en dur :
- `remise.plafond.{ROLE}` : plafond de remise par rôle approbateur (valeurs à valider)
- `reservation.duree_jours` : 7 (R12)
- `tva.taux` : 18 (à valider avant les documents officiels)

Modifiable uniquement par l'admin (`PUT /parametres/{cle}`), avec journalisation.

---

## 3. Règles métier

| Code | Règle | Où la faire respecter |
|---|---|---|
| R1 | Connexion email + mot de passe ; compte inactif refusé | Login + middleware `compte.actif` |
| R2 | Un rôle par utilisateur ; droits via le rôle uniquement | Colonne `role_id` NOT NULL ; pas de droits individuels |
| R3 | Non-admin filtré sur son agence | Scope global + Policies |
| R4 | Stock jamais négatif | `lockForUpdate` + contrôle + CHECK en base |
| R5 | Variation de stock = mouvement, même transaction | `StockService` seul autorisé à modifier `stocks` |
| R6 | Total = somme des lignes ; prix figé ; vente annulée restaure le stock ; jamais supprimée | `VenteService` |
| R7 | Alerte de stock bas calculée à la lecture | Requête `quantite < stock_minimum` |
| R8 | Désactivation, jamais suppression | Pas de route DELETE sur ces entités |
| R9 | Prix gros ≤ prix détail | Form Request + CHECK en base |
| R10 | Remise dans le plafond de l'approbateur ; approuvée par admin ou responsable de son agence | `RemiseService` ; table `remises` |
| R11 | Vente à crédit : client obligatoire ; paiement ≤ solde | `CreditService` + CHECK |
| R12 | Réservation 7 jours ; stock disponible = quantité − réservé ; expiration libère | `ReservationService` + tâche planifiée horaire |
| R13 | Réception : stock et statut de commande mis à jour ensemble ; réception ≤ reste | `ReceptionService` |
| R14 | Transfert : stock modifié **uniquement** à la validation par le responsable destinataire | `TransfertService::valider()` |
| R15 | Une clôture par agence et par jour ; figée | Contrainte unique + `ClotureService` |
| R16 | Annulation de vente : admin seul, motif obligatoire | Policy + Form Request |
| R17 | Annuler une vente à crédit annule la dette | `VenteService::annuler()` |
| R18 | Un devis ne modifie jamais le stock | `DevisService` n'appelle jamais `StockService` |
| R19 | Un bon de livraison par vente au maximum | Contrainte unique `vente_id` |
| R20 | Un responsable est rattaché à une seule agence | Colonne `agence_id` ; contrôle en service |

### 3.1 Machines d'état

Toute transition absente de ce tableau est refusée avec `409`.

| Entité | États | Transitions |
|---|---|---|
| Vente | VALIDEE, ANNULEE | VALIDEE → ANNULEE (admin, motif, R16) |
| Remise | EN_ATTENTE, APPROUVEE, REFUSEE, UTILISEE | EN_ATTENTE → APPROUVEE / REFUSEE ; APPROUVEE → UTILISEE (à la vente) |
| Devis | BROUILLON, VALIDE, EXPIRE, CONVERTI | BROUILLON → VALIDE → EXPIRE ; VALIDE → CONVERTI (crée une vente) |
| Réservation | ACTIVE, HONOREE, EXPIREE, ANNULEE | ACTIVE → HONOREE / EXPIREE / ANNULEE |
| Commande | EN_ATTENTE, PARTIELLEMENT_LIVREE, TOTALEMENT_LIVREE | Calculé par les réceptions |
| Transfert | EN_ATTENTE, VALIDE, ANNULE | EN_ATTENTE → VALIDE (destinataire) ; EN_ATTENTE → ANNULE (source) |
| Bon de livraison | PREPARE, EN_ROUTE, LIVRE | PREPARE → EN_ROUTE → LIVRE |
| Clôture | (créée) | Aucune modification |

### 3.2 Calculs

- Score de fidélité : voir MCD backend §4 (A, B, C sur 12 mois ; sans crédit : C = 50).
- Solde d'une vente à crédit = montant total − somme des paiements.
- Stock disponible = quantité − quantité réservée.
- Clôture : totaux calculés une fois, puis figés.

---

## 4. Endpoints par domaine

| Domaine | Méthode et chemin | Rôles | Phase |
|---|---|---|---|
| Auth | POST /auth/login, POST /auth/logout, GET /auth/me | Tous | 1 |
| Utilisateurs | GET/POST /users, PUT /users/{id}, PATCH /users/{id}/desactiver, PATCH /users/{id}/role | Admin | 1 |
| Agences | GET/POST/PUT /agences, PATCH /agences/{id}/desactiver | Admin | 1 |
| Paramètres | GET /parametres, PUT /parametres/{cle} | Admin | 2 |
| Catégories | GET/POST/PUT /categories | Admin | 1 |
| Produits | GET/POST/PUT /produits, PATCH /produits/{id}/desactiver | Admin, Magasinier (écriture) ; tous (lecture) | 1 |
| Stocks | GET /stocks, GET /stocks/alertes | Selon agence | 1 |
| Mouvements | POST /mouvements-stock, GET /mouvements-stock | Admin, Magasinier | 1 |
| Ventes | POST /ventes, GET /ventes, GET /ventes/{id}, POST /ventes/{id}/annuler | Caissier, Responsable (lecture), Admin | 1 |
| Ventes à crédit | POST /ventes/{id}/paiements | Caissier, Admin | 2 |
| Remises | POST /remises (demande), GET /remises, POST /remises/{id}/approuver, POST /remises/{id}/refuser | Caissier (demande), Responsable, Admin | 2 |
| Clients | GET/POST/PUT /clients, PATCH /clients/{id}/desactiver, GET /clients/{id}/historique, GET /clients/{id}/dettes | Caissier, Admin, Responsable (lecture) | 2 |
| Classement | GET /clients/classement?agence_id=&limit=10 | Admin, Responsable | 2 |
| Devis | GET/POST/PUT /devis, POST /devis/{id}/convertir | Caissier, Admin | 2 |
| Réservations | GET/POST /reservations, POST /reservations/{id}/liberer | Caissier, Responsable, Admin (libération : Responsable, Admin) | 2 |
| Fournisseurs | GET/POST/PUT /fournisseurs | Admin | 2 |
| Commandes | GET/POST /commandes, POST /commandes/{id}/receptions | Admin, Magasinier | 2 |
| Pertes | POST /pertes | Magasinier, Caissier | 2 |
| Retours | POST /retours | Caissier (client), Magasinier (fournisseur) | 2 |
| Dashboard | GET /dashboard/direction, GET /dashboard/agence | Admin ; Responsable, Caissier, Magasinier (agence) | 1 |
| Transferts | POST /transferts, GET /transferts, POST /transferts/{id}/valider, POST /transferts/{id}/annuler | Magasinier (création), Responsable (validation) | 3 |
| Dépenses | GET/POST /depenses | Caissier, Admin | 3 |
| Clôtures | POST /clotures, GET /clotures, GET /clotures/{id}, GET /clotures/{id}/pdf | Caissier, Admin ; lecture Responsable | 3 |
| Livraisons | GET/POST /bons-livraison, PATCH /bons-livraison/{id}/statut | Caissier, Magasinier | 3 |
| Documents | GET /documents/{type}/{id} | Selon la ressource | 2-3 |
| Journal | GET /journal-actions | Admin | 1 |
| Synchronisation | POST /sync | Tous (selon permissions) | 3 |

---

## 5. Étapes de construction

Chaque étape se termine par un résultat testé dans Postman. Ne pas passer à la suivante tant que la précédente n'est pas verte.

### Étape 0 — Décisions (bloquant)
Trancher les points de `mld-backend-v1.0.md` §7 et de `mcd-backend-v3.1.md` §6.

**Fini quand :** les réponses figurent dans l'avenant v3.1.

### Étape 1 — Socle : auth, rôles, agences, journal (phase 1)
- Migrations 1 à 4 du MLD (rôles, permissions, agences, users, parametres, journal_actions).
- Seeders : rôles, permissions, agences démo, un compte par rôle.
- Auth, middlewares `auth:sanctum`, `compte.actif`, permissions par route.
- Gestion des utilisateurs et des agences (admin), avec journalisation.

**Fini quand :**
- Un caissier se connecte et reçoit son rôle et son agence.
- Un compte désactivé reçoit `401`, et ses tokens sont révoqués.
- Un caissier qui appelle `POST /users` reçoit `403`.
- Chaque création ou désactivation d'utilisateur crée une entrée dans `journal_actions`.

### Étape 2 — Catalogue et stock (phase 1)
- Migrations 5 et 6 (categories, produits, stocks).
- Endpoints produits, catégories, stocks, alertes, mouvements.
- Règles R4, R5, R7, R8, R9.

**Fini quand :**
- Prix gros > prix détail : `422`.
- Sortie supérieure au stock : `409 STOCK_INSUFFISANT`, aucun mouvement créé.
- Entrée puis sortie : quantité et mouvement cohérents.
- `GET /stocks/alertes` ne liste que l'agence de l'utilisateur.

### Étape 3 — Ventes au comptant (phase 1)
- Migrations 12 et 17 (`ventes` sans `remise_id`, `devis_id`, `reservation_id` ; `lignes_vente` ; `mouvements_stock` en version minimale).
- VenteService : calcul des montants côté serveur, prix figé, décrément du stock, numéro généré.
- Annulation par admin uniquement, avec motif, restauration du stock et entrée dans `journal_actions`.

**Fini quand :**
- Le total envoyé par le client est ignoré au profit du calcul serveur.
- Stock insuffisant sur une ligne : aucune donnée enregistrée.
- Annulation par caissier : `403`. Sans motif : `422`. Avec motif (admin) : stock restauré, statut ANNULEE, journal créé.
- Rejouer la même requête avec le même `uuid` : pas de doublon.

### Étape 4 — Tableaux de bord (phase 1)
- `GET /dashboard/direction` et `GET /dashboard/agence`.
- Indicateurs : CA jour, semaine, mois ; produits les plus vendus ; stocks bas.
- Le magasinier ne reçoit aucune donnée financière.

**Fini quand :** le CA d'une agence n'inclut pas les ventes d'une autre. Un magasinier reçoit `403` sur `/dashboard/direction`.

**Jalon phase 1 :** parcours complet dans Postman (login par rôle, catalogue, mouvements, vente, annulation, tableaux de bord).

### Étape 5 — Clients et crédit (phase 2)
- Migrations 7, 13 (clients, paiements) et ajout de `client_id` et `date_echeance` sur `ventes`.
- Endpoints clients, dettes, paiements.
- R11, R17.

**Fini quand :**
- Vente à crédit sans client : `422`.
- Paiement supérieur au solde : `422`.
- Annulation d'une vente à crédit : la dette disparaît du total du client (selon la décision de l'avenant).

### Étape 6 — Remises (phase 2)
- Migration 8 (`remises`) puis ajout de `remise_id` sur `ventes`.
- Demande, approbation, refus. Plafond lu dans `parametres`.
- R10.

**Fini quand :**
- Remise au-delà du plafond de l'approbateur : `422`.
- Responsable d'une autre agence : `403`.
- Remise approuvée : utilisable une seule fois (statut UTILISEE).

### Étape 7 — Classement des clients (phase 2)
- `ScoreFideliteService` : A, B, C sur 12 mois, portée agence ou globale.
- `GET /clients/classement`.

**Fini quand :** un jeu de test de 3 clients donne le score attendu, à la décimale près. Un client sans achat sur 12 mois a un score de 0. Test unitaire sur la formule.

### Étape 8 — Devis et réservations (phase 2)
- Migrations 9 et 10. Ajout de `devis_id` et `reservation_id` sur `ventes`.
- Tâche planifiée horaire pour l'expiration des réservations.
- R12, R18.

**Fini quand :**
- Créer un devis ne change aucune ligne de `stocks`.
- Réservation de 5 : stock disponible −5. Après 7 jours (date figée en test) : libéré.
- Conversion d'un devis : une vente est créée, le stock baisse à cet instant seulement.

### Étape 9 — Fournisseurs et réceptions (phase 2)
- Migrations 14 et 15.
- R13.

**Fini quand :**
- Réception partielle : statut PARTIELLEMENT_LIVREE, stock augmenté.
- Réception supérieure au reste : `422`.
- Réception complète : TOTALEMENT_LIVREE.

### Étape 10 — Pertes et retours (phase 2)
- Migration 17 (`retours`) et ajout de `retour_id` sur `mouvements_stock`.
- Pertes : mouvement SORTIE avec catégorie. Retour client : ENTREE. Retour fournisseur : SORTIE.

**Fini quand :** chaque opération crée un mouvement tracé et met à jour `stocks` dans la même transaction.

### Étape 11 — Transferts (phase 3)
- Migration 16.
- `TransfertService::valider()` : `lockForUpdate` sur les deux lignes de stock, deux mouvements, statut VALIDE.
- R14.

**Fini quand :**
- Création : aucun stock modifié.
- Validation par une autre agence : `403`.
- Validation : deux mouvements, source baissée, destination augmentée.
- Validation d'un transfert déjà validé : `409`.

### Étape 12 — Caisse et dépenses (phase 3)
- Migration 19.
- `ClotureService` : calcule espèces, Mobile Money, crédit, dépenses, bénéfice, puis fige.
- R15.

**Fini quand :**
- Totaux exacts sur un jeu de test de la journée.
- Seconde clôture du même jour : `409`.
- Aucune route de modification de clôture.

### Étape 13 — Livraisons (phase 3)
- Migration 20.
- R19.

**Fini quand :** deuxième bon pour la même vente : `409`. Transition sautée (PREPARE → LIVRE) : `409`.

### Étape 14 — Documents PDF (phases 2 et 3)
- Reçu, facture, devis, bon de commande, bon de transfert, rapport de caisse, relevé de dette.
- Les exigences fiscales (IFU, TVA, e-MECeF) ne sont implémentées qu'après validation (avenant §3).

**Fini quand :** chaque PDF contient le bon numéro et les bons montants, et seul un utilisateur ayant accès à la ressource peut le télécharger.

### Étape 15 — Synchronisation hors ligne (phase 3)
- `POST /sync` : lot ordonné d'opérations. Réponse par opération : succès, déjà existant (idempotence), erreur métier.
- Une erreur sur une opération n'arrête pas le lot.

**Fini quand :** rejouer le même lot ne crée aucun doublon. Un lot mêlant une vente valide et une vente à stock insuffisant donne un succès et une erreur, et la vente valide est enregistrée.

---

## 6. Checklist avant chaque livraison

- [ ] Migration réversible (`down()` fonctionnel)
- [ ] Contraintes en base (unique, CHECK, clés étrangères) en plus de la validation applicative
- [ ] Policy ou middleware sur chaque route
- [ ] Scope agence appliqué (R3)
- [ ] Aucune route DELETE sur les entités à suppression logique (R8)
- [ ] Action sensible journalisée dans `journal_actions`
- [ ] Format d'erreur conforme à §1.3
- [ ] Tests Feature et Unit
- [ ] Requêtes Postman ajoutées et exportées
- [ ] Seeders à jour

---

## 7. Récapitulatif par phase

| Phase | Étapes | Jalon |
|---|---|---|
| 1 | 1 à 4 | Login par rôle, catalogue, stock, vente, annulation, tableaux de bord, journal |
| 2 | 5 à 10, 14 (documents de base) | Crédit, remises, classement, devis, réservations, fournisseurs, pertes et retours |
| 3 | 11 à 13, 14 (documents logistiques), 15 | Transferts, clôture, livraisons, synchronisation |
