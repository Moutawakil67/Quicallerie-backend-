<?php

namespace App\Services;

use App\Exceptions\MetierException;
use App\Models\Devis;
use App\Models\Produit;
use App\Models\User;
use App\Models\Vente;
use Illuminate\Support\Facades\DB;

class DevisService
{
    public function __construct(private readonly VenteService $venteService)
    {
    }

    public function creer(array $data, User $user): Devis
    {
        $agenceId = $user->isAdmin() ? (int) ($data['agence_id'] ?? 0) : (int) $user->agence_id;
        if ($agenceId <= 0) {
            throw new MetierException('Une agence est requise.', 'AGENCE_REQUISE', 422);
        }

        return DB::transaction(function () use ($data, $user, $agenceId) {
            $lignes = $this->preparerLignes($data['lignes']);
            $montantTotal = collect($lignes)->sum('montant_ligne');

            $devis = Devis::create([
                'numero' => NumeroService::generer('D', 'devis', $agenceId),
                'agence_id' => $agenceId,
                'user_id' => $user->id,
                'client_id' => $data['client_id'] ?? null,
                'date_devis' => $data['date_devis'] ?? now()->toDateString(),
                'date_validite' => $data['date_validite'],
                'montant_total' => $montantTotal,
                'statut' => $data['statut'] ?? 'BROUILLON',
            ]);

            $devis->lignes()->createMany($lignes);

            return $devis->load(['lignes.produit', 'client', 'agence']);
        });
    }

    public function modifier(Devis $devis, array $data, User $user): Devis
    {
        if (! $user->isAdmin() && $user->agence_id !== $devis->agence_id) {
            throw new MetierException('Accès refusé.', 'ACCES_REFUSE', 403);
        }

        if (in_array($devis->statut, ['CONVERTI', 'EXPIRE'], true)) {
            throw new MetierException('Un devis converti ou expiré ne peut plus être modifié.', 'DEVIS_FIGE', 409);
        }

        return DB::transaction(function () use ($devis, $data) {
            $updates = [
                'client_id' => $data['client_id'] ?? $devis->client_id,
                'date_validite' => $data['date_validite'] ?? $devis->date_validite,
            ];

            if (! empty($data['lignes'])) {
                $lignes = $this->preparerLignes($data['lignes']);
                $devis->lignes()->delete();
                $devis->lignes()->createMany($lignes);
                $updates['montant_total'] = collect($lignes)->sum('montant_ligne');
            }

            $devis->update($updates);

            return $devis->fresh(['lignes.produit', 'client', 'agence']);
        });
    }

    public function valider(Devis $devis, User $user): Devis
    {
        if (! $user->isAdmin() && $user->agence_id !== $devis->agence_id) {
            throw new MetierException('Accès refusé.', 'ACCES_REFUSE', 403);
        }

        if ($devis->statut !== 'BROUILLON') {
            throw new MetierException('Seul un devis en brouillon peut être validé.', 'TRANSITION_INVALIDE', 409);
        }

        $devis->update(['statut' => 'VALIDE']);

        return $devis->fresh(['lignes.produit', 'client', 'agence']);
    }

    public function convertirEnVente(Devis $devis, array $data, User $user): Vente
    {
        if (! $user->isAdmin() && $user->agence_id !== $devis->agence_id) {
            throw new MetierException('Accès refusé.', 'ACCES_REFUSE', 403);
        }

        if ($devis->statut !== 'VALIDE') {
            throw new MetierException('Seul un devis validé peut être converti en vente.', 'TRANSITION_INVALIDE', 409);
        }

        $devis->load('lignes');

        $payload = [
            'uuid' => $data['uuid'] ?? null,
            'agence_id' => $devis->agence_id,
            'client_id' => $data['client_id'] ?? $devis->client_id,
            'remise_id' => $data['remise_id'] ?? null,
            'devis_id' => $devis->id,
            'mode_paiement' => $data['mode_paiement'] ?? 'ESPECES',
            'reference_mobile_money' => $data['reference_mobile_money'] ?? null,
            'date_echeance' => $data['date_echeance'] ?? null,
            'lignes' => $devis->lignes->map(fn ($l) => [
                'produit_id' => $l->produit_id,
                'quantite' => $l->quantite,
                'type_prix' => 'DETAIL',
            ])->all(),
        ];

        return $this->venteService->creer($payload, $user);
    }

    private function preparerLignes(array $lignesInput): array
    {
        $produits = Produit::whereIn('id', collect($lignesInput)->pluck('produit_id')->unique())->get()->keyBy('id');
        $lignes = [];

        foreach ($lignesInput as $index => $item) {
            $produit = $produits->get($item['produit_id']);
            if (! $produit || ! $produit->actif) {
                throw new MetierException('Produit introuvable ou désactivé.', 'PRODUIT_INACTIF', 422, [
                    "lignes.{$index}.produit_id" => ['Produit introuvable ou désactivé.'],
                ]);
            }

            $prix = ($item['type_prix'] ?? 'DETAIL') === 'GROS' ? $produit->prix_gros : $produit->prix_detail;
            $quantite = (int) $item['quantite'];

            $lignes[] = [
                'produit_id' => $produit->id,
                'quantite' => $quantite,
                'prix_unitaire' => $prix,
                'montant_ligne' => $quantite * $prix,
            ];
        }

        return $lignes;
    }
}
