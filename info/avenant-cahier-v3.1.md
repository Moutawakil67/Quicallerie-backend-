# Avenant v3.1 au cahier des charges v3.0 — Quincaillerie Pro Bénin

**Version :** 3.1 — Décembre 2026
**S'applique à :** `cahier-des-charges-quincaillerie-v3.md`
**Motif :** aligner le cahier sur le modèle de données (MCD v3.1, MLD v1.0) et sur les consignes backend (v1.1).

Les sections non citées ci-dessous restent inchangées.

---

## 1. Remises (section 4.3)

Remplacer le texte actuel par :

- Une remise est **demandée**, puis **approuvée** ou **refusée**, **avant** la vente. La vente la référence ensuite.
- Qui peut approuver : l'administrateur, ou le responsable de l'agence concernée.
- Le montant accordé ne peut pas dépasser le **plafond du rôle approbateur**.
- Plafonds retenus (à valider) : caissier 3 %, responsable 8 %, administrateur 12 %. Ces valeurs sont modifiables par l'administrateur.
- Chaque demande, approbation ou refus est journalisé (demandeur, approbateur, date).

## 2. Annulation de vente (section 4.2)

Ajouter :
- L'annulation est enregistrée avec son auteur et sa date.
- Toute annulation est journalisée.

## 3. Documents fiscaux (section 15)

Le mapping d'interfaces mentionne des exigences fiscales non décrites dans le cahier : identifiant fiscal (IFU), registre de commerce (RCCM), TVA 18 % sur le groupe B, QR code e-MECeF et signature électronique de la facture.

**Statut : à valider avec un comptable ou un conseiller fiscal avant toute implémentation.** Ces exigences ne sont pas intégrées au périmètre v3.1.

## 4. Bon de livraison (section 13)

Le bon de livraison comporte, en plus du nom du livreur :
- le nom du chauffeur,
- l'immatriculation du camion.

## 5. Devis (section 5)

Ajouter :
- Un devis peut être **converti en vente** en un clic. Il passe alors à l'état CONVERTI.
- Un devis converti ne peut plus être modifié.

## 6. Réservations (section 6)

Ajouter :
- Une réservation **honorée** devient une vente. La vente est liée à la réservation.
- La libération manuelle est tracée (auteur et date).

## 7. Traçabilité des mouvements de stock

Chaque mouvement de stock est relié à son origine : vente, annulation de vente, réception de commande, transfert, retour ou perte. La traçabilité est ainsi complète.

## 8. Journal d'audit (nouvelle section 17 bis)

Le système enregistre dans un journal les actions sensibles :
- annulation de vente,
- demande, approbation et refus de remise,
- création de clôture de caisse,
- validation et annulation de transfert,
- création, désactivation et changement de rôle d'un utilisateur,
- libération de réservation,
- modification d'un paramètre.

Le journal n'est jamais modifiable ni supprimable. Il est consultable par l'administrateur.

## 9. Paramètres (nouvelle section 17 ter)

Les règles chiffrées sont modifiables par l'administrateur, sans intervention technique :
- plafonds de remise par rôle,
- durée de réservation (7 jours par défaut),
- taux de TVA (à valider, voir section 3).

## 10. Points restant à trancher

1. **Remise avant vente** : confirmer le fonctionnement décrit au §1.
2. **Plafonds de remise** : confirmer 3 %, 8 %, 12 %.
3. **Annulation d'une vente à crédit ayant déjà reçu des paiements** : (a) remboursement enregistré, ou (b) annulation refusée tant qu'il existe des paiements.
4. **Fiabilité d'un client sans crédit** : valeur neutre de 50 retenue. Confirmer.
5. **Magasinier et commandes** : crée-t-il les bons de commande, ou seulement les réceptions ?
6. **Numérotation des documents** : proposition d'un compteur par agence et par année (ex. V-2026-000001), à valider.
