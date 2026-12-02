# MCD backend v3.1 — Application de gestion de quincaillerie

**Version :** 3.1 — Décembre 2026
**Remplace :** `mcd-quincaillerie-stitch.md` v3.0 (partie B uniquement ; la partie interfaces reste valable)
**Sources :** cahier des charges v3.0 + avenant v3.1, règles R1 à R20
**Suite :** voir `mld-backend-v1.0.md` pour le modèle logique (tables, clés, contraintes)

---

## 1. Conventions

- Montants : entiers en FCFA (pas de centimes).
- Dates : date-heure en UTC, date seule pour les échéances et les clôtures.
- `uuid` : identifiant de création côté client, unique, pour l'idempotence hors ligne. Présent sur : ventes, paiements, mouvements de stock, clients, réservations, retours, dépenses, clôtures de caisse.
- Suppression : logique (`actif`, `statut`). Les ventes, mouvements, clôtures et journal ne sont jamais supprimés.

---

## 2. Entités et attributs

### 2.1 Sécurité et organisation
- **Role** : id, code (ADMIN, RESPONSABLE, CAISSIER, MAGASINIER), libellé
- **Permission** : id, code (ex. `ventes.creer`), libellé, description
- **Utilisateur** : id, nom, email (unique), mot de passe (haché), actif, dernière connexion
- **Agence** : id, nom (unique), adresse, téléphone, actif
- **Parametre** : id, clé (unique), valeur, dernière modification par, date de modification
- **JournalAction** : id, action, entité concernée, identifiant de l'entité, détails (JSON), adresse IP, date-heure

### 2.2 Catalogue et stock
- **Categorie** : id, nom (unique), description
- **Produit** : id, nom, description, prix détail, prix gros, stock minimum, actif
- **Stock** : quantité, quantité réservée. Une ligne par produit et par agence.
- **MouvementStock** : id, uuid, type (ENTREE, SORTIE), quantité (> 0), origine (VENTE, ANNULATION_VENTE, RECEPTION, TRANSFERT, RETOUR, PERTE, MANUEL), motif, catégorie de motif (CASSE, VOL, PEREMPTION, AUTRE), date-heure

### 2.3 Ventes et encaissements
- **Vente** : id, uuid, numéro (unique), date-heure, montant brut, montant remise, montant total, mode de paiement (ESPECES, MOBILE_MONEY, CREDIT), référence Mobile Money, date d'échéance, statut (VALIDEE, ANNULEE), motif d'annulation, date d'annulation
- **LigneVente** : quantité (> 0), prix unitaire (figé), type de prix (DETAIL, GROS), montant de la ligne
- **Paiement** : id, uuid, montant (> 0), mode (ESPECES, MOBILE_MONEY), référence, date-heure
- **Remise** : id, montant, motif, statut (EN_ATTENTE, APPROUVEE, REFUSEE), date de décision

### 2.4 Clients
- **Client** : id, uuid, nom, téléphone, adresse, type (PARTICULIER, MACON, ENTREPRENEUR, AUTRE), actif

### 2.5 Devis et réservations
- **Devis** : id, numéro (unique), date, date de validité, montant total, statut (BROUILLON, VALIDE, EXPIRE, CONVERTI)
- **LigneDevis** : quantité, prix unitaire, montant de la ligne
- **Reservation** : id, uuid, numéro (unique), date de réservation, date d'expiration, statut (ACTIVE, HONOREE, EXPIREE, ANNULEE), date de libération
- **LigneReservation** : quantité

### 2.6 Fournisseurs et commandes
- **Fournisseur** : id, nom, contact, actif
- **Commande** : id, numéro (unique), date, statut (EN_ATTENTE, PARTIELLEMENT_LIVREE, TOTALEMENT_LIVREE)
- **LigneCommande** : quantité commandée, quantité reçue, prix unitaire

### 2.7 Transferts, caisse, livraisons, retours
- **TransfertStock** : id, numéro (unique), quantité, statut (EN_ATTENTE, VALIDE, ANNULE), date d'envoi, date de réception
- **Depense** : id, uuid, date, montant, libellé, catégorie
- **ClotureCaisse** : id, uuid, date de clôture, total espèces, total Mobile Money, total crédit, total dépenses, bénéfice net (peut être négatif)
- **BonLivraison** : id, numéro (unique), adresse de livraison, nom du livreur, chauffeur, immatriculation du camion, frais de livraison, statut (PREPARE, EN_ROUTE, LIVRE), date de livraison
- **Retour** : id, uuid, type (CLIENT, FOURNISSEUR), quantité (> 0), motif, décision (REMBOURSEMENT, ECHANGE ; retours clients uniquement), date

---

## 3. Relations et cardinalités

Lecture : chaque ligne donne la cardinalité **côté entité de gauche**, c'est-à-dire combien d'occurrences de l'entité participent à la relation pour une occurrence de l'autre entité.

### 3.1 Sécurité
| Relation | Entités | Cardinalités | Règle |
|---|---|---|---|
| Attribuer | Permission ↔ Role | (0,n) ↔ (0,n) | Droits portés par le rôle uniquement (R2) |
| Posséder | Role → Utilisateur | (1,1) ↔ (0,n) | Un utilisateur a exactement un rôle (R2) |
| Affecter | Agence → Utilisateur | (0,1) ↔ (0,n) | Un utilisateur est rattaché à une agence au maximum (R20). L'administrateur n'en a pas |
| Effectuer | Utilisateur → JournalAction | (0,1) ↔ (0,n) | Une action système peut ne pas avoir d'auteur |

### 3.2 Catalogue et stock
| Relation | Entités | Cardinalités | Règle |
|---|---|---|---|
| Classer | Categorie → Produit | (0,n) ↔ (1,1) | Un produit a une seule catégorie |
| Stocker | Produit ↔ Agence | (0,n) ↔ (0,n) | Porte la quantité et la quantité réservée. Une ligne par couple (R4, R5) |
| Porter sur | Produit → MouvementStock | (0,n) ↔ (1,1) | Un mouvement concerne un seul produit |
| Se dérouler dans | Agence → MouvementStock | (0,n) ↔ (1,1) | Un mouvement a lieu dans une seule agence |
| Effectuer | Utilisateur → MouvementStock | (0,n) ↔ (1,1) | Un mouvement est tracé à son auteur |
| Générer (vente) | Vente → MouvementStock | (0,1) ↔ (0,n) | Une vente produit plusieurs mouvements (lignes), ou aucun si annulée sans restauration |
| Générer (retour) | Retour → MouvementStock | (0,1) ↔ (0,n) | Un retour produit un mouvement |
| Réceptionner | LigneCommande → MouvementStock | (0,1) ↔ (0,n) | Une réception partielle produit plusieurs mouvements |
| Générer (transfert) | TransfertStock → MouvementStock | (0,1) ↔ (0,2) | Un transfert validé produit deux mouvements (sortie et entrée) |

### 3.3 Ventes
| Relation | Entités | Cardinalités | Règle |
|---|---|---|---|
| Réaliser | Agence → Vente | (0,n) ↔ (1,1) | Une vente a lieu dans une seule agence (R3) |
| Enregistrer | Utilisateur → Vente | (0,n) ↔ (1,1) | Une vente est validée par un seul utilisateur |
| Annuler | Utilisateur → Vente | (0,n) ↔ (0,1) | Une vente annulée est annulée par un seul utilisateur, l'administrateur (R16) |
| Composer | Vente → LigneVente | (1,1) ↔ (1,n) | Une vente a au moins une ligne (R6) |
| Concerner | Produit → LigneVente | (0,n) ↔ (1,1) | Une ligne porte sur un seul produit |
| Acheter | Client → Vente | (0,n) ↔ (0,1) | Une vente peut être rattachée à un client. Obligatoire pour le crédit (R11) |
| Appliquer | Remise → Vente | (0,1) ↔ (0,1) | Une remise approuvée est appliquée à au plus une vente (R10) |
| Régler | Vente → Paiement | (1,1) ↔ (0,n) | Une vente à crédit reçoit plusieurs paiements (R11) |
| Encaisser | Utilisateur → Paiement | (0,n) ↔ (1,1) | Un paiement est encaissé par un seul utilisateur |
| Livrer | Vente → BonLivraison | (0,1) ↔ (1,1) | Un bon de livraison au maximum par vente (R19) |
| Issue de | Devis → Vente | (0,1) ↔ (0,1) | Une vente peut provenir d'un devis, un devis donne une vente au maximum |
| Issue de | Reservation → Vente | (0,1) ↔ (0,1) | Une réservation honorée donne une vente |

### 3.4 Remises
| Relation | Entités | Cardinalités | Règle |
|---|---|---|---|
| Demander | Utilisateur → Remise | (0,n) ↔ (1,1) | Une remise est demandée par un seul utilisateur |
| Décider | Utilisateur → Remise | (0,n) ↔ (0,1) | Une remise est approuvée ou refusée par un seul utilisateur (admin ou responsable de l'agence) |
| Se rattacher | Agence → Remise | (0,n) ↔ (1,1) | Une remise appartient à une agence |

### 3.5 Clients, devis, réservations
| Relation | Entités | Cardinalités | Règle |
|---|---|---|---|
| Demander | Client → Devis | (0,n) ↔ (0,1) | Un devis concerne un client au maximum |
| Composer | Devis → LigneDevis | (1,1) ↔ (1,n) | Un devis a au moins une ligne |
| Concerner | Produit → LigneDevis | (0,n) ↔ (1,1) | |
| Établir | Utilisateur → Devis | (0,n) ↔ (1,1) | |
| Faire | Client → Reservation | (0,n) ↔ (1,1) | Une réservation appartient à un client |
| Se dérouler dans | Agence → Reservation | (0,n) ↔ (1,1) | |
| Créer | Utilisateur → Reservation | (0,n) ↔ (1,1) | |
| Libérer | Utilisateur → Reservation | (0,n) ↔ (0,1) | Libération manuelle par admin ou responsable (R12) |
| Composer | Reservation → LigneReservation | (1,1) ↔ (1,n) | |
| Concerner | Produit → LigneReservation | (0,n) ↔ (1,1) | |

### 3.6 Fournisseurs et commandes
| Relation | Entités | Cardinalités | Règle |
|---|---|---|---|
| Fournir | Fournisseur ↔ Produit | (0,n) ↔ (0,n) | Porte un prix d'achat de référence (optionnel) |
| Passer | Fournisseur → Commande | (0,n) ↔ (1,1) | |
| Destiner | Agence → Commande | (0,n) ↔ (1,1) | Agence qui reçoit la livraison |
| Créer | Utilisateur → Commande | (0,n) ↔ (1,1) | |
| Composer | Commande → LigneCommande | (1,1) ↔ (1,n) | |
| Concerner | Produit → LigneCommande | (0,n) ↔ (1,1) | |
| Retourner | Fournisseur → Retour | (0,n) ↔ (0,1) | Retour fournisseur uniquement |

### 3.7 Transferts
| Relation | Entités | Cardinalités | Règle |
|---|---|---|---|
| Concerner | TransfertStock → Produit | (1,1) ↔ (0,n) | Un bon porte sur un produit |
| Expédier | Agence → TransfertStock | (0,n) ↔ (1,1) | Agence source (≠ destination) |
| Recevoir | Agence → TransfertStock | (0,n) ↔ (1,1) | Agence destinataire |
| Initier | Utilisateur → TransfertStock | (0,n) ↔ (1,1) | Magasinier de la source |
| Valider | Utilisateur → TransfertStock | (0,n) ↔ (0,1) | Responsable de la destination (R14) |

### 3.8 Caisse, dépenses, retours
| Relation | Entités | Cardinalités | Règle |
|---|---|---|---|
| Engager | Agence → Depense | (0,n) ↔ (1,1) | |
| Saisir | Utilisateur → Depense | (0,n) ↔ (1,1) | |
| Clôturer | Agence → ClotureCaisse | (0,n) ↔ (1,1) | Une clôture par agence et par jour (R15) |
| Réaliser | Utilisateur → ClotureCaisse | (0,n) ↔ (1,1) | |
| Rattacher | Vente → Retour | (0,n) ↔ (0,1) | Retour client |
| Concerner | Produit → Retour | (0,n) ↔ (1,1) | |
| Enregistrer | Utilisateur → Retour | (0,n) ↔ (1,1) | |

---

## 4. Valeurs calculées (jamais stockées)

- **Stock disponible** = quantité − quantité réservée (réservations actives non expirées).
- **Alerte de stock bas** : quantité dans l'agence < stock minimum (R7).
- **Solde d'une vente à crédit** = montant total − somme des paiements.
- **Reste dû d'un client** = somme des soldes de ses ventes à crédit validées.
- **Score de fidélité** (12 derniers mois) : `0,40 × A + 0,30 × B + 0,30 × C`
  - A = montant total des ventes validées du client ÷ montant du meilleur client de la portée × 100
  - B = nombre de ventes validées du client ÷ nombre de ventes du client le plus fréquent de la portée × 100
  - C = part des ventes à crédit soldées au plus tard à leur date d'échéance × 100 (sans crédit : 50)
- **Totaux de clôture** : calculés une fois à la clôture, puis figés.
- **Tableau de bord** : CA, bénéfices, produits les plus vendus, top 10 clients, dettes, commandes et transferts en cours.

---

## 5. Règles de gestion portées par le modèle

| Code | Règle | Porté par |
|---|---|---|
| R1 | Connexion email + mot de passe ; compte inactif refusé | Utilisateur.actif |
| R2 | Un rôle par utilisateur, droits uniquement via le rôle | Posséder, Attribuer |
| R3 | Filtrage par agence côté serveur pour les non-admins | Réaliser, Affecter |
| R4 | Stock jamais négatif | Stock (quantité ≥ 0) |
| R5 | Toute variation de stock passe par un mouvement | Porter sur, Générer |
| R6 | Total = somme des lignes ; prix figé ; vente annulée restaure le stock | Vente, LigneVente |
| R7 | Alerte de stock bas calculée à la lecture | Calcul |
| R8 | Désactivation, jamais suppression | actif, statut |
| R9 | Prix gros ≤ prix détail | Produit |
| R10 | Remise approuvée, dans le plafond du rôle approbateur | Remise, Décider, Appliquer |
| R11 | Vente à crédit : client obligatoire, paiement ≤ solde | Acheter, Régler |
| R12 | Réservation 7 jours, stock bloqué puis libéré | Reservation, Stocker |
| R13 | Réception : stock et statut de commande mis à jour ensemble | Réceptionner |
| R14 | Transfert : stock modifié à la validation seulement | Valider, Générer |
| R15 | Une clôture par agence et par jour, figée | ClotureCaisse |
| R16 | Annulation de vente réservée à l'admin, motif obligatoire | Annuler |
| R17 | Annuler une vente à crédit annule la dette | Régler |
| R18 | Un devis ne modifie jamais le stock | Devis (aucune relation Stocker) |
| R19 | Un bon de livraison par vente au maximum | Livrer |
| R20 | Un responsable rattaché à une seule agence | Affecter |

---

## 6. Points à trancher (bloquants pour les migrations)

1. **Remise avant vente** : je retiens qu'une remise est approuvée **avant** la vente, puis appliquée à celle-ci. À confirmer.
2. **Plafonds de remise** : hypothèse retenue — caissier 3 %, responsable 8 %, admin 12 % (mapping écran 35). Le cahier v3 proposait 10 %. Valeurs stockées dans `Parametre`, modifiables.
3. **Paiements à l'annulation d'une vente à crédit** : à définir (remboursement, ou annulation bloquée si paiements).
4. **Valeur neutre de la fiabilité** (50) pour un client sans crédit.
5. **Magasinier et commandes** : crée-t-il les bons de commande ou seulement les réceptions ?
