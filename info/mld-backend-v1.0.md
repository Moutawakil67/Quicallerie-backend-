# MLD backend v1.0 — Application de gestion de quincaillerie

**Version :** 1.0 — Décembre 2026
**Base de référence :** `mcd-backend-v3.1.md`
**SGBD cible :** MySQL 8.0.16 ou plus (contraintes CHECK supportées) ou PostgreSQL 14 ou plus

---

## 1. Conventions

- **Clés primaires** : `id` `BIGINT UNSIGNED AUTO_INCREMENT`.
- **Clés étrangères** : `<entité>_id`. Toutes en `ON DELETE RESTRICT` (aucune suppression physique). `ON UPDATE CASCADE`.
- **Montants** : `BIGINT UNSIGNED` en FCFA, sauf le bénéfice net (`BIGINT` signé).
- **Quantités** : `INT UNSIGNED`.
- **Dates** : `DATETIME` (UTC) ; `DATE` pour échéances et clôtures.
- **Énumérations** : `VARCHAR(30)` + contrainte `CHECK`. Cela évite les problèmes de migration des `ENUM` MySQL.
- **Colonnes techniques** : `created_at`, `updated_at` sur chaque table, sauf indication contraire.
- **`uuid`** : `CHAR(36)`, `UNIQUE`, obligatoire sur les tables marquées ✱ (idempotence hors ligne).
- **Index** : chaque clé étrangère est indexée. Les index composés sont listés ci-dessous.

---

## 2. Tables

### 2.1 `roles`
| Colonne | Type | Contraintes |
|---|---|---|
| id | BIGINT UNSIGNED | PK |
| code | VARCHAR(20) | UNIQUE, NOT NULL, CHECK (code IN ('ADMIN','RESPONSABLE','CAISSIER','MAGASINIER')) |
| libelle | VARCHAR(100) | NOT NULL |

### 2.2 `permissions`
| Colonne | Type | Contraintes |
|---|---|---|
| id | BIGINT UNSIGNED | PK |
| code | VARCHAR(60) | UNIQUE, NOT NULL (format `module.action`) |
| libelle | VARCHAR(120) | NOT NULL |
| description | VARCHAR(255) | NULL |

### 2.3 `permission_role`
| Colonne | Type | Contraintes |
|---|---|---|
| role_id | BIGINT UNSIGNED | PK (composite), FK → roles.id |
| permission_id | BIGINT UNSIGNED | PK (composite), FK → permissions.id |

### 2.4 `agences`
| Colonne | Type | Contraintes |
|---|---|---|
| id | BIGINT UNSIGNED | PK |
| nom | VARCHAR(120) | UNIQUE, NOT NULL |
| adresse | VARCHAR(255) | NULL |
| telephone | VARCHAR(30) | NULL |
| actif | BOOLEAN | NOT NULL, DEFAULT TRUE |

### 2.5 `users`
| Colonne | Type | Contraintes |
|---|---|---|
| id | BIGINT UNSIGNED | PK |
| role_id | BIGINT UNSIGNED | NOT NULL, FK → roles.id, INDEX |
| agence_id | BIGINT UNSIGNED | NULL, FK → agences.id, INDEX (NULL pour ADMIN) |
| nom | VARCHAR(120) | NOT NULL |
| email | VARCHAR(190) | UNIQUE, NOT NULL |
| password | VARCHAR(255) | NOT NULL (haché) |
| actif | BOOLEAN | NOT NULL, DEFAULT TRUE |
| derniere_connexion | DATETIME | NULL |
| remember_token | VARCHAR(100) | NULL |

*Règle applicative (R20, R3) : un utilisateur ADMIN n'a pas d'agence ; les autres en ont une. Vérifié dans le Form Request et le service, pas en base.*

### 2.6 `parametres`
| Colonne | Type | Contraintes |
|---|---|---|
| id | BIGINT UNSIGNED | PK |
| cle | VARCHAR(80) | UNIQUE, NOT NULL |
| valeur | VARCHAR(255) | NOT NULL |
| modifie_par_user_id | BIGINT UNSIGNED | NULL, FK → users.id |

**Valeurs initiales (seeder)** :
| cle | valeur | Commentaire |
|---|---|---|
| remise.plafond.CAISSIER | 3 | Pourcentage. Hypothèse à valider |
| remise.plafond.RESPONSABLE | 8 | Pourcentage. Hypothèse à valider |
| remise.plafond.ADMIN | 12 | Pourcentage. Hypothèse à valider |
| reservation.duree_jours | 7 | R12 |
| tva.taux | 18 | Fiscal, à valider avant les documents officiels |

### 2.7 `journal_actions`
| Colonne | Type | Contraintes |
|---|---|---|
| id | BIGINT UNSIGNED | PK |
| user_id | BIGINT UNSIGNED | NULL, FK → users.id, INDEX (NULL pour action système) |
| agence_id | BIGINT UNSIGNED | NULL, FK → agences.id |
| action | VARCHAR(60) | NOT NULL (ex. `vente.annuler`, `remise.approuver`, `cloture.creer`, `transfert.valider`, `utilisateur.changer_role`) |
| entite | VARCHAR(60) | NOT NULL (nom logique de la table) |
| entite_id | BIGINT UNSIGNED | NOT NULL |
| details | JSON | NULL |
| adresse_ip | VARCHAR(45) | NULL |
| created_at | DATETIME | NOT NULL (pas d'updated_at) |

*Index : (entite, entite_id) ; (user_id, created_at).*

### 2.8 `categories`
| Colonne | Type | Contraintes |
|---|---|---|
| id | BIGINT UNSIGNED | PK |
| nom | VARCHAR(120) | UNIQUE, NOT NULL |
| description | VARCHAR(255) | NULL |

### 2.9 `produits`
| Colonne | Type | Contraintes |
|---|---|---|
| id | BIGINT UNSIGNED | PK |
| categorie_id | BIGINT UNSIGNED | NOT NULL, FK → categories.id, INDEX |
| nom | VARCHAR(160) | NOT NULL |
| description | TEXT | NULL |
| prix_detail | BIGINT UNSIGNED | NOT NULL |
| prix_gros | BIGINT UNSIGNED | NOT NULL, CHECK (prix_gros <= prix_detail) (R9) |
| stock_minimum | INT UNSIGNED | NOT NULL, DEFAULT 0 |
| actif | BOOLEAN | NOT NULL, DEFAULT TRUE (R8) |

*Index : (nom).*

### 2.10 `stocks`
| Colonne | Type | Contraintes |
|---|---|---|
| id | BIGINT UNSIGNED | PK |
| produit_id | BIGINT UNSIGNED | NOT NULL, FK → produits.id |
| agence_id | BIGINT UNSIGNED | NOT NULL, FK → agences.id |
| quantite | INT UNSIGNED | NOT NULL, DEFAULT 0 |
| quantite_reservee | INT UNSIGNED | NOT NULL, DEFAULT 0 |
| — | — | UNIQUE (produit_id, agence_id) |
| — | — | CHECK (quantite_reservee <= quantite) |

*Verrouillage : `SELECT … FOR UPDATE` sur cette ligne avant toute modification (R4, R5).*

### 2.11 `remises`
| Colonne | Type | Contraintes |
|---|---|---|
| id | BIGINT UNSIGNED | PK |
| agence_id | BIGINT UNSIGNED | NOT NULL, FK → agences.id, INDEX |
| demandeur_user_id | BIGINT UNSIGNED | NOT NULL, FK → users.id |
| approbateur_user_id | BIGINT UNSIGNED | NULL, FK → users.id |
| montant | BIGINT UNSIGNED | NOT NULL, CHECK (montant > 0) |
| pourcentage | DECIMAL(5,2) | NOT NULL, CHECK (pourcentage > 0 AND pourcentage <= 100) |
| motif | VARCHAR(255) | NULL |
| statut | VARCHAR(30) | NOT NULL, DEFAULT 'EN_ATTENTE', CHECK (statut IN ('EN_ATTENTE','APPROUVEE','REFUSEE','UTILISEE')) |
| decided_at | DATETIME | NULL |

*Un pourcentage est stocké, car la remise s'applique à un montant brut connu au moment de la vente. Le plafond est vérifié à l'approbation (R10).*

### 2.12 `clients`
| Colonne | Type | Contraintes |
|---|---|---|
| id | BIGINT UNSIGNED | PK |
| uuid ✱ | CHAR(36) | UNIQUE, NOT NULL |
| nom | VARCHAR(160) | NOT NULL |
| telephone | VARCHAR(30) | NULL, INDEX |
| adresse | VARCHAR(255) | NULL |
| type | VARCHAR(30) | NOT NULL, DEFAULT 'PARTICULIER', CHECK (type IN ('PARTICULIER','MACON','ENTREPRENEUR','AUTRE')) |
| actif | BOOLEAN | NOT NULL, DEFAULT TRUE |

### 2.13 `devis`
| Colonne | Type | Contraintes |
|---|---|---|
| id | BIGINT UNSIGNED | PK |
| numero | VARCHAR(30) | UNIQUE, NOT NULL |
| agence_id | BIGINT UNSIGNED | NOT NULL, FK → agences.id, INDEX |
| user_id | BIGINT UNSIGNED | NOT NULL, FK → users.id |
| client_id | BIGINT UNSIGNED | NULL, FK → clients.id, INDEX |
| date_devis | DATE | NOT NULL |
| date_validite | DATE | NOT NULL, CHECK (date_validite >= date_devis) |
| montant_total | BIGINT UNSIGNED | NOT NULL |
| statut | VARCHAR(30) | NOT NULL, DEFAULT 'BROUILLON', CHECK (statut IN ('BROUILLON','VALIDE','EXPIRE','CONVERTI')) |

### 2.14 `lignes_devis`
| Colonne | Type | Contraintes |
|---|---|---|
| id | BIGINT UNSIGNED | PK |
| devis_id | BIGINT UNSIGNED | NOT NULL, FK → devis.id, INDEX |
| produit_id | BIGINT UNSIGNED | NOT NULL, FK → produits.id |
| quantite | INT UNSIGNED | NOT NULL, CHECK (quantite > 0) |
| prix_unitaire | BIGINT UNSIGNED | NOT NULL |
| montant_ligne | BIGINT UNSIGNED | NOT NULL, CHECK (montant_ligne = quantite * prix_unitaire) |

### 2.15 `reservations`
| Colonne | Type | Contraintes |
|---|---|---|
| id | BIGINT UNSIGNED | PK |
| uuid ✱ | CHAR(36) | UNIQUE, NOT NULL |
| numero | VARCHAR(30) | UNIQUE, NOT NULL |
| agence_id | BIGINT UNSIGNED | NOT NULL, FK → agences.id, INDEX |
| client_id | BIGINT UNSIGNED | NOT NULL, FK → clients.id, INDEX |
| user_id | BIGINT UNSIGNED | NOT NULL, FK → users.id (créée par) |
| date_reservation | DATETIME | NOT NULL |
| date_expiration | DATETIME | NOT NULL, CHECK (date_expiration > date_reservation) |
| statut | VARCHAR(30) | NOT NULL, DEFAULT 'ACTIVE', CHECK (statut IN ('ACTIVE','HONOREE','EXPIREE','ANNULEE')) |
| liberee_par_user_id | BIGINT UNSIGNED | NULL, FK → users.id |
| liberee_at | DATETIME | NULL |

*Index : (statut, date_expiration) pour la tâche planifiée d'expiration.*

### 2.16 `lignes_reservation`
| Colonne | Type | Contraintes |
|---|---|---|
| id | BIGINT UNSIGNED | PK |
| reservation_id | BIGINT UNSIGNED | NOT NULL, FK → reservations.id, INDEX |
| produit_id | BIGINT UNSIGNED | NOT NULL, FK → produits.id |
| quantite | INT UNSIGNED | NOT NULL, CHECK (quantite > 0) |

### 2.17 `ventes`
| Colonne | Type | Contraintes |
|---|---|---|
| id | BIGINT UNSIGNED | PK |
| uuid ✱ | CHAR(36) | UNIQUE, NOT NULL |
| numero | VARCHAR(30) | UNIQUE, NOT NULL (ex. V-2026-000001) |
| agence_id | BIGINT UNSIGNED | NOT NULL, FK → agences.id, INDEX |
| user_id | BIGINT UNSIGNED | NOT NULL, FK → users.id (enregistrée par), INDEX |
| client_id | BIGINT UNSIGNED | NULL, FK → clients.id, INDEX |
| remise_id | BIGINT UNSIGNED | NULL, UNIQUE, FK → remises.id |
| devis_id | BIGINT UNSIGNED | NULL, UNIQUE, FK → devis.id |
| reservation_id | BIGINT UNSIGNED | NULL, UNIQUE, FK → reservations.id |
| date_vente | DATETIME | NOT NULL, INDEX |
| montant_brut | BIGINT UNSIGNED | NOT NULL |
| montant_remise | BIGINT UNSIGNED | NOT NULL, DEFAULT 0, CHECK (montant_remise <= montant_brut) |
| montant_total | BIGINT UNSIGNED | NOT NULL, CHECK (montant_total = montant_brut - montant_remise) |
| mode_paiement | VARCHAR(30) | NOT NULL, CHECK (mode_paiement IN ('ESPECES','MOBILE_MONEY','CREDIT')) |
| reference_mobile_money | VARCHAR(60) | NULL |
| date_echeance | DATE | NULL |
| statut | VARCHAR(30) | NOT NULL, DEFAULT 'VALIDEE', CHECK (statut IN ('VALIDEE','ANNULEE')) |
| motif_annulation | VARCHAR(255) | NULL |
| annulee_par_user_id | BIGINT UNSIGNED | NULL, FK → users.id |
| annulee_at | DATETIME | NULL |

**Contraintes de cohérence (CHECK)** :
- `mode_paiement <> 'CREDIT' OR client_id IS NOT NULL` (R11)
- `statut <> 'ANNULEE' OR (motif_annulation IS NOT NULL AND annulee_par_user_id IS NOT NULL)` (R16)
- `mode_paiement <> 'MOBILE_MONEY' OR reference_mobile_money IS NOT NULL`

*Une vente n'est jamais supprimée (R6, R8).*

### 2.18 `lignes_vente`
| Colonne | Type | Contraintes |
|---|---|---|
| id | BIGINT UNSIGNED | PK |
| vente_id | BIGINT UNSIGNED | NOT NULL, FK → ventes.id, INDEX |
| produit_id | BIGINT UNSIGNED | NOT NULL, FK → produits.id, INDEX |
| quantite | INT UNSIGNED | NOT NULL, CHECK (quantite > 0) |
| prix_unitaire | BIGINT UNSIGNED | NOT NULL (figé à la vente, R6) |
| type_prix | VARCHAR(20) | NOT NULL, CHECK (type_prix IN ('DETAIL','GROS')) |
| montant_ligne | BIGINT UNSIGNED | NOT NULL, CHECK (montant_ligne = quantite * prix_unitaire) |

### 2.19 `paiements`
| Colonne | Type | Contraintes |
|---|---|---|
| id | BIGINT UNSIGNED | PK |
| uuid ✱ | CHAR(36) | UNIQUE, NOT NULL |
| vente_id | BIGINT UNSIGNED | NOT NULL, FK → ventes.id, INDEX |
| user_id | BIGINT UNSIGNED | NOT NULL, FK → users.id (encaissé par) |
| montant | BIGINT UNSIGNED | NOT NULL, CHECK (montant > 0) |
| mode | VARCHAR(30) | NOT NULL, CHECK (mode IN ('ESPECES','MOBILE_MONEY')) |
| reference | VARCHAR(60) | NULL |
| date_paiement | DATETIME | NOT NULL |

*Contrôle de service (R11) : la somme des paiements ne dépasse jamais le montant total, vérifiée sous verrou sur la vente.*

### 2.20 `fournisseurs`
| Colonne | Type | Contraintes |
|---|---|---|
| id | BIGINT UNSIGNED | PK |
| nom | VARCHAR(160) | NOT NULL |
| contact | VARCHAR(160) | NULL |
| actif | BOOLEAN | NOT NULL, DEFAULT TRUE |

### 2.21 `fournisseur_produit`
| Colonne | Type | Contraintes |
|---|---|---|
| fournisseur_id | BIGINT UNSIGNED | PK (composite), FK → fournisseurs.id |
| produit_id | BIGINT UNSIGNED | PK (composite), FK → produits.id |
| prix_achat_reference | BIGINT UNSIGNED | NULL |

### 2.22 `commandes`
| Colonne | Type | Contraintes |
|---|---|---|
| id | BIGINT UNSIGNED | PK |
| numero | VARCHAR(30) | UNIQUE, NOT NULL |
| fournisseur_id | BIGINT UNSIGNED | NOT NULL, FK → fournisseurs.id, INDEX |
| agence_id | BIGINT UNSIGNED | NOT NULL, FK → agences.id, INDEX |
| user_id | BIGINT UNSIGNED | NOT NULL, FK → users.id (créée par) |
| date_commande | DATE | NOT NULL |
| statut | VARCHAR(30) | NOT NULL, DEFAULT 'EN_ATTENTE', CHECK (statut IN ('EN_ATTENTE','PARTIELLEMENT_LIVREE','TOTALEMENT_LIVREE')) |

### 2.23 `lignes_commande`
| Colonne | Type | Contraintes |
|---|---|---|
| id | BIGINT UNSIGNED | PK |
| commande_id | BIGINT UNSIGNED | NOT NULL, FK → commandes.id, INDEX |
| produit_id | BIGINT UNSIGNED | NOT NULL, FK → produits.id |
| quantite_commandee | INT UNSIGNED | NOT NULL, CHECK (quantite_commandee > 0) |
| quantite_recue | INT UNSIGNED | NOT NULL, DEFAULT 0, CHECK (quantite_recue <= quantite_commandee) |
| prix_unitaire | BIGINT UNSIGNED | NOT NULL |

### 2.24 `transferts_stock`
| Colonne | Type | Contraintes |
|---|---|---|
| id | BIGINT UNSIGNED | PK |
| numero | VARCHAR(30) | UNIQUE, NOT NULL |
| produit_id | BIGINT UNSIGNED | NOT NULL, FK → produits.id |
| agence_source_id | BIGINT UNSIGNED | NOT NULL, FK → agences.id |
| agence_destination_id | BIGINT UNSIGNED | NOT NULL, FK → agences.id |
| quantite | INT UNSIGNED | NOT NULL, CHECK (quantite > 0) |
| initie_par_user_id | BIGINT UNSIGNED | NOT NULL, FK → users.id |
| valide_par_user_id | BIGINT UNSIGNED | NULL, FK → users.id |
| statut | VARCHAR(30) | NOT NULL, DEFAULT 'EN_ATTENTE', CHECK (statut IN ('EN_ATTENTE','VALIDE','ANNULE')) |
| date_envoi | DATETIME | NOT NULL |
| date_reception | DATETIME | NULL |

*CHECK (agence_source_id <> agence_destination_id). Index : (statut, agence_destination_id).*

### 2.25 `retours`
| Colonne | Type | Contraintes |
|---|---|---|
| id | BIGINT UNSIGNED | PK |
| uuid ✱ | CHAR(36) | UNIQUE, NOT NULL |
| type | VARCHAR(20) | NOT NULL, CHECK (type IN ('CLIENT','FOURNISSEUR')) |
| produit_id | BIGINT UNSIGNED | NOT NULL, FK → produits.id |
| agence_id | BIGINT UNSIGNED | NOT NULL, FK → agences.id |
| user_id | BIGINT UNSIGNED | NOT NULL, FK → users.id |
| vente_id | BIGINT UNSIGNED | NULL, FK → ventes.id |
| fournisseur_id | BIGINT UNSIGNED | NULL, FK → fournisseurs.id |
| quantite | INT UNSIGNED | NOT NULL, CHECK (quantite > 0) |
| motif | VARCHAR(255) | NOT NULL |
| decision | VARCHAR(20) | NULL, CHECK (decision IN ('REMBOURSEMENT','ECHANGE')) |
| date_retour | DATETIME | NOT NULL |

**Contraintes de cohérence** :
- `type = 'CLIENT' OR (vente_id IS NULL AND decision IS NULL)`
- `type = 'FOURNISSEUR' OR fournisseur_id IS NULL`
- `type = 'CLIENT' AND decision IS NOT NULL` ou `type = 'FOURNISSEUR' AND decision IS NULL`, au choix (à implémenter côté service si le moteur ne supporte pas la combinaison)

### 2.26 `mouvements_stock`
| Colonne | Type | Contraintes |
|---|---|---|
| id | BIGINT UNSIGNED | PK |
| uuid ✱ | CHAR(36) | UNIQUE, NOT NULL |
| produit_id | BIGINT UNSIGNED | NOT NULL, FK → produits.id |
| agence_id | BIGINT UNSIGNED | NOT NULL, FK → agences.id |
| user_id | BIGINT UNSIGNED | NOT NULL, FK → users.id |
| type | VARCHAR(20) | NOT NULL, CHECK (type IN ('ENTREE','SORTIE')) |
| quantite | INT UNSIGNED | NOT NULL, CHECK (quantite > 0) |
| origine | VARCHAR(30) | NOT NULL, CHECK (origine IN ('VENTE','ANNULATION_VENTE','RECEPTION','TRANSFERT','RETOUR','PERTE','MANUEL')) |
| categorie_motif | VARCHAR(30) | NULL, CHECK (categorie_motif IS NULL OR categorie_motif IN ('CASSE','VOL','PEREMPTION','AUTRE')) |
| motif | VARCHAR(255) | NULL |
| vente_id | BIGINT UNSIGNED | NULL, FK → ventes.id, INDEX |
| retour_id | BIGINT UNSIGNED | NULL, FK → retours.id, INDEX |
| ligne_commande_id | BIGINT UNSIGNED | NULL, FK → lignes_commande.id, INDEX |
| transfert_id | BIGINT UNSIGNED | NULL, FK → transferts_stock.id, INDEX |
| date_mouvement | DATETIME | NOT NULL, INDEX |

*Index : (produit_id, agence_id, date_mouvement). Un mouvement est créé dans la même transaction que la variation de `stocks` (R5). La table n'a pas de `updated_at`.*

### 2.27 `depenses`
| Colonne | Type | Contraintes |
|---|---|---|
| id | BIGINT UNSIGNED | PK |
| uuid ✱ | CHAR(36) | UNIQUE, NOT NULL |
| agence_id | BIGINT UNSIGNED | NOT NULL, FK → agences.id, INDEX |
| user_id | BIGINT UNSIGNED | NOT NULL, FK → users.id |
| date_depense | DATE | NOT NULL, INDEX |
| montant | BIGINT UNSIGNED | NOT NULL, CHECK (montant > 0) |
| libelle | VARCHAR(255) | NOT NULL |
| categorie | VARCHAR(60) | NULL |

### 2.28 `clotures_caisse`
| Colonne | Type | Contraintes |
|---|---|---|
| id | BIGINT UNSIGNED | PK |
| uuid ✱ | CHAR(36) | UNIQUE, NOT NULL |
| agence_id | BIGINT UNSIGNED | NOT NULL, FK → agences.id |
| user_id | BIGINT UNSIGNED | NOT NULL, FK → users.id |
| date_cloture | DATE | NOT NULL |
| total_especes | BIGINT UNSIGNED | NOT NULL |
| total_mobile_money | BIGINT UNSIGNED | NOT NULL |
| total_credit | BIGINT UNSIGNED | NOT NULL |
| total_depenses | BIGINT UNSIGNED | NOT NULL |
| benefice_net | BIGINT | NOT NULL |
| — | — | UNIQUE (agence_id, date_cloture) (R15) |

*Table sans `updated_at` : une clôture ne se modifie pas.*

### 2.29 `bons_livraison`
| Colonne | Type | Contraintes |
|---|---|---|
| id | BIGINT UNSIGNED | PK |
| numero | VARCHAR(30) | UNIQUE, NOT NULL |
| vente_id | BIGINT UNSIGNED | NOT NULL, UNIQUE, FK → ventes.id (R19) |
| adresse_livraison | VARCHAR(255) | NOT NULL |
| nom_livreur | VARCHAR(120) | NULL |
| chauffeur | VARCHAR(120) | NULL |
| immatriculation | VARCHAR(30) | NULL |
| frais_livraison | BIGINT UNSIGNED | NOT NULL, DEFAULT 0 |
| statut | VARCHAR(30) | NOT NULL, DEFAULT 'PREPARE', CHECK (statut IN ('PREPARE','EN_ROUTE','LIVRE')) |
| date_livraison | DATETIME | NULL |

---

## 3. Tables techniques (Laravel)

Générées par Laravel ou Sanctum, à ne pas modifier :
- `personal_access_tokens` (Sanctum)
- `password_reset_tokens`
- `jobs`, `failed_jobs`, `cache` (si utilisés)

---

## 4. Index récapitulatifs

| Table | Index | Usage |
|---|---|---|
| users | (role_id), (agence_id), (email) unique | Filtrage par agence, login |
| stocks | (produit_id, agence_id) unique | Lecture et verrou du stock |
| mouvements_stock | (produit_id, agence_id, date_mouvement) | Historique, alertes |
| ventes | (agence_id, date_vente), (statut), (client_id) | Journal, dashboard, dettes |
| paiements | (vente_id) | Solde des ventes à crédit |
| reservations | (statut, date_expiration) | Expiration planifiée |
| transferts_stock | (statut, agence_destination_id) | Validations en attente |
| journal_actions | (entite, entite_id), (user_id, created_at) | Audit |
| clotures_caisse | (agence_id, date_cloture) unique | Une clôture par jour |

---

## 5. Ordre de création des migrations

Les clés étrangères imposent cet ordre. Les références circulaires (ventes ↔ remises, mouvements ↔ retours) sont résolues en créant les colonnes concernées dans une migration ultérieure.

1. `roles`, `permissions`, `permission_role`
2. `agences`
3. `users`
4. `parametres`, `journal_actions`
5. `categories`, `produits`
6. `stocks`
7. `clients`
8. `remises` (sans `remise_id` dans `ventes`)
9. `devis`, `lignes_devis`
10. `reservations`, `lignes_reservation`
11. `ventes` (avec `remise_id`, `devis_id`, `reservation_id`)
12. `lignes_vente`
13. `paiements`
14. `fournisseurs`, `fournisseur_produit`
15. `commandes`, `lignes_commande`
16. `transferts_stock`
17. `retours`
18. `mouvements_stock` (avec `vente_id`, `retour_id`, `ligne_commande_id`, `transfert_id`)
19. `depenses`, `clotures_caisse`
20. `bons_livraison`

**Migration de correction** : si une table référencée n'existe pas encore lors de la création de `remises` ou de `mouvements_stock`, créer la colonne et la clé étrangère dans une migration séparée, placée après la table cible.

---

## 6. Données initiales (seeders)

- `roles` : 4 lignes.
- `permissions` et `permission_role` : matrice de la partie C du MCD backend.
- `agences` : Cotonou, Calavi, Parakou (démo).
- `parametres` : valeurs du tableau 2.6.
- `categories` : vis et boulons, peinture, plomberie, électricité, outillage, ciment, fer.
- `users` : un compte par rôle, rattaché à une agence (sauf admin).

---

## 7. Points à valider avant les migrations

1. Confirmer les plafonds de remise (2.6).
2. Confirmer le fonctionnement « remise avant vente » (2.11, 2.17).
3. Les paiements à l'annulation d'une vente à crédit, car la table `paiements` doit pouvoir supporter un remboursement si retenu (un mode `REMBOURSEMENT` serait à ajouter).
4. Le format des numéros de documents (V-, D-, R-, C-, T-, BL-, CL-) : un compteur par agence et par année est recommandé, à valider.
