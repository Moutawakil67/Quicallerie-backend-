<?php

namespace App\Services;

use App\Exceptions\MetierException;
use App\Models\Devis;
use App\Models\Produit;
use App\Models\Remise;
use App\Models\Reservation;
use App\Models\User;
use App\Models\Vente;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class VenteService
{
    public function __construct(private readonly StockService $stockService)
    {
    }

    public function creer(array $data, User $user): Vente
    {
        $uuid = $data['uuid'] ?? (string) Str::uuid();
        $existante = Vente::where('uuid', $uuid)->with(['lignes.produit', 'client', 'remise'])->first();
        if ($existante) {
            return $existante;
        }

        $agenceId = $user->isAdmin()
            ? (int) ($data['agence_id'] ?? 0)
            : (int) $user->agence_id;

        if ($agenceId <= 0) {
            throw new MetierException('Une agence est obligatoire pour enregistrer une vente.', 'AGENCE_REQUISE', 422);
        }

        if ($data['mode_paiement'] === 'CREDIT' && empty($data['client_id'])) {
            throw new MetierException('Un client est obligatoire pour une vente à crédit (R11).', 'CLIENT_OBLIGATOIRE', 422, [
                'client_id' => ['Un client est obligatoire pour une vente à crédit.'],
            ]);
        }

        if ($data['mode_paiement'] === 'MOBILE_MONEY' && empty($data['reference_mobile_money'])) {
            throw new MetierException('La référence Mobile Money est obligatoire.', 'REFERENCE_REQUISE', 422, [
                'reference_mobile_money' => ['La référence Mobile Money est obligatoire.'],
            ]);
        }

        return DB::transaction(function () use ($data, $user, $uuid, $agenceId) {
            $lignesInput = $data['lignes'];
            $produits = Produit::whereIn('id', collect($lignesInput)->pluck('produit_id')->unique())->get()->keyBy('id');

            $montantBrut = 0;
            $lignesPreparees = [];
            foreach ($lignesInput as $index => $ligne) {
                $produit = $produits->get($ligne['produit_id']);
                if (! $produit || ! $produit->actif) {
                    throw new MetierException('Produit introuvable ou désactivé.', 'PRODUIT_INACTIF', 422, [
                        "lignes.{$index}.produit_id" => ['Produit introuvable ou désactivé.'],
                    ]);
                }

                $typePrix = $ligne['type_prix'] ?? 'DETAIL';
                $prixUnitaire = $typePrix === 'GROS' ? $produit->prix_gros : $produit->prix_detail;
                $quantite = (int) $ligne['quantite'];
                $montantLigne = $quantite * $prixUnitaire;
                $montantBrut += $montantLigne;

                $lignesPreparees[] = [
                    'index' => $index,
                    'produit_id' => $produit->id,
                    'quantite' => $quantite,
                    'prix_unitaire' => $prixUnitaire,
                    'type_prix' => $typePrix,
                    'montant_ligne' => $montantLigne,
                ];
            }

            // Remise approuvée avant la vente (R10)
            $montantRemise = 0;
            $remise = null;
            if (! empty($data['remise_id'])) {
                $remise = Remise::where('id', $data['remise_id'])->lockForUpdate()->first();
                if (! $remise || $remise->agence_id !== $agenceId) {
                    throw new MetierException('Remise invalide pour cette agence.', 'REMISE_INVALIDE', 403);
                }
                if ($remise->statut !== 'APPROUVEE') {
                    throw new MetierException('La remise doit être approuvée et non utilisée.', 'REMISE_NON_UTILISABLE', 409);
                }
                $montantRemise = min($remise->montant, $montantBrut);
                $remise->update(['statut' => 'UTILISEE']);
            }

            // Si issue d'une réservation, on libère le stock bloqué avant le décrément réel
            if (! empty($data['reservation_id'])) {
                $reservation = Reservation::with('lignes')->where('id', $data['reservation_id'])->lockForUpdate()->first();
                if (! $reservation || $reservation->agence_id !== $agenceId || $reservation->statut !== 'ACTIVE') {
                    throw new MetierException('Réservation invalide ou non active.', 'RESERVATION_INVALIDE', 409);
                }
                foreach ($reservation->lignes as $lr) {
                    $this->stockService->libererReservation($lr->produit_id, $agenceId, $lr->quantite);
                }
                $reservation->update(['statut' => 'HONOREE']);
            }

            // Si issue d'un devis, on le marque CONVERTI
            if (! empty($data['devis_id'])) {
                $devis = Devis::where('id', $data['devis_id'])->lockForUpdate()->first();
                if (! $devis || $devis->agence_id !== $agenceId || $devis->statut !== 'VALIDE') {
                    throw new MetierException('Le devis doit être validé avant conversion.', 'DEVIS_INVALIDE', 409);
                }
                $devis->update(['statut' => 'CONVERTI']);
            }

            $montantTotal = $montantBrut - $montantRemise;

            $vente = Vente::create([
                'uuid' => $uuid,
                'numero' => NumeroService::generer('V', 'ventes', $agenceId),
                'agence_id' => $agenceId,
                'user_id' => $user->id,
                'client_id' => $data['client_id'] ?? null,
                'remise_id' => $remise?->id,
                'devis_id' => $data['devis_id'] ?? null,
                'reservation_id' => $data['reservation_id'] ?? null,
                'date_vente' => $data['date_vente'] ?? now(),
                'montant_brut' => $montantBrut,
                'montant_remise' => $montantRemise,
                'montant_total' => $montantTotal,
                'mode_paiement' => $data['mode_paiement'],
                'reference_mobile_money' => $data['reference_mobile_money'] ?? null,
                'date_echeance' => $data['date_echeance'] ?? null,
                'statut' => 'VALIDEE',
            ]);

            // Tri par produit_id pour verrouiller les stocks dans un ordre stable
            $lignesTriees = collect($lignesPreparees)->sortBy('produit_id')->values();
            foreach ($lignesTriees as $ligne) {
                $vente->lignes()->create([
                    'produit_id' => $ligne['produit_id'],
                    'quantite' => $ligne['quantite'],
                    'prix_unitaire' => $ligne['prix_unitaire'],
                    'type_prix' => $ligne['type_prix'],
                    'montant_ligne' => $ligne['montant_ligne'],
                ]);

                $this->stockService->sortie(
                    $ligne['produit_id'],
                    $agenceId,
                    $ligne['quantite'],
                    'VENTE',
                    $user->id,
                    ['vente_id' => $vente->id],
                    "lignes.{$ligne['index']}.quantite"
                );
            }

            return $vente->load(['lignes.produit', 'client', 'agence', 'remise']);
        });
    }

    public function annuler(Vente $vente, string $motif, User $admin): Vente
    {
        if (! $admin->isAdmin()) {
            throw new MetierException('Seul l\'administrateur peut annuler une vente (R16).', 'ACTION_INTERDITE', 403);
        }

        if ($vente->statut === 'ANNULEE') {
            throw new MetierException('Cette vente est déjà annulée.', 'VENTE_DEJA_ANNULEE', 409);
        }

        return DB::transaction(function () use ($vente, $motif, $admin) {
            $vente->load('lignes');

            foreach ($vente->lignes->sortBy('produit_id') as $ligne) {
                $this->stockService->entree(
                    $ligne->produit_id,
                    $vente->agence_id,
                    $ligne->quantite,
                    'ANNULATION_VENTE',
                    $admin->id,
                    ['vente_id' => $vente->id, 'motif' => $motif]
                );
            }

            $vente->update([
                'statut' => 'ANNULEE',
                'motif_annulation' => $motif,
                'annulee_par_user_id' => $admin->id,
                'annulee_at' => now(),
            ]);

            JournalService::enregistrer(
                'vente.annuler',
                'ventes',
                $vente->id,
                ['numero' => $vente->numero, 'motif' => $motif, 'montant_total' => $vente->montant_total],
                $vente->agence_id
            );

            return $vente->fresh(['lignes.produit', 'client', 'agence', 'annuleePar']);
        });
    }
}
