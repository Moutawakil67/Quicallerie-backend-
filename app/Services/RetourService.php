<?php

namespace App\Services;

use App\Exceptions\MetierException;
use App\Models\MouvementStock;
use App\Models\Retour;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class RetourService
{
    public function __construct(private readonly StockService $stockService)
    {
    }

    public function enregistrerPerte(array $data, User $user): MouvementStock
    {
        $agenceId = $user->isAdmin() ? (int) ($data['agence_id'] ?? 0) : (int) $user->agence_id;
        if ($agenceId <= 0) {
            throw new MetierException('Une agence est requise.', 'AGENCE_REQUISE', 422);
        }

        return $this->stockService->sortie(
            (int) $data['produit_id'],
            $agenceId,
            (int) $data['quantite'],
            'PERTE',
            $user->id,
            [
                'uuid' => $data['uuid'] ?? null,
                'categorie_motif' => $data['categorie_motif'],
                'motif' => $data['motif'] ?? null,
            ]
        );
    }

    public function enregistrerRetour(array $data, User $user): Retour
    {
        $uuid = $data['uuid'] ?? (string) Str::uuid();
        $existant = Retour::where('uuid', $uuid)->with(['produit', 'agence'])->first();
        if ($existant) {
            return $existant;
        }

        $agenceId = $user->isAdmin() ? (int) ($data['agence_id'] ?? 0) : (int) $user->agence_id;
        if ($agenceId <= 0) {
            throw new MetierException('Une agence est requise.', 'AGENCE_REQUISE', 422);
        }

        if ($data['type'] === 'CLIENT' && empty($data['decision'])) {
            throw new MetierException('La décision (REMBOURSEMENT ou ECHANGE) est obligatoire pour un retour client.', 'DECISION_REQUISE', 422, [
                'decision' => ['La décision est obligatoire pour un retour client.'],
            ]);
        }

        if ($data['type'] === 'FOURNISSEUR' && empty($data['fournisseur_id'])) {
            throw new MetierException('Le fournisseur est obligatoire pour un retour fournisseur.', 'FOURNISSEUR_REQUIS', 422, [
                'fournisseur_id' => ['Le fournisseur est obligatoire.'],
            ]);
        }

        return DB::transaction(function () use ($data, $user, $uuid, $agenceId) {
            $retour = Retour::create([
                'uuid' => $uuid,
                'type' => $data['type'],
                'produit_id' => $data['produit_id'],
                'agence_id' => $agenceId,
                'user_id' => $user->id,
                'vente_id' => $data['type'] === 'CLIENT' ? ($data['vente_id'] ?? null) : null,
                'fournisseur_id' => $data['type'] === 'FOURNISSEUR' ? ($data['fournisseur_id'] ?? null) : null,
                'quantite' => (int) $data['quantite'],
                'motif' => $data['motif'],
                'decision' => $data['type'] === 'CLIENT' ? $data['decision'] : null,
                'date_retour' => now(),
            ]);

            if ($retour->type === 'CLIENT') {
                $this->stockService->entree(
                    $retour->produit_id,
                    $agenceId,
                    $retour->quantite,
                    'RETOUR',
                    $user->id,
                    ['retour_id' => $retour->id, 'motif' => $retour->motif]
                );
            } else {
                $this->stockService->sortie(
                    $retour->produit_id,
                    $agenceId,
                    $retour->quantite,
                    'RETOUR',
                    $user->id,
                    ['retour_id' => $retour->id, 'motif' => $retour->motif]
                );
            }

            return $retour->load(['produit', 'agence', 'vente', 'fournisseur']);
        });
    }
}
