<?php

namespace App\Services;

use App\Exceptions\MetierException;
use App\Models\BonLivraison;
use App\Models\User;
use App\Models\Vente;
use Illuminate\Support\Facades\DB;

class LivraisonService
{
    private const TRANSITIONS = [
        'PREPARE' => 'EN_ROUTE',
        'EN_ROUTE' => 'LIVRE',
    ];

    public function creer(array $data, User $user): BonLivraison
    {
        $vente = Vente::findOrFail($data['vente_id']);

        if (! $user->isAdmin() && $user->agence_id !== $vente->agence_id) {
            throw new MetierException('Accès refusé pour cette agence.', 'ACCES_REFUSE', 403);
        }

        if ($vente->statut !== 'VALIDEE') {
            throw new MetierException('Impossible de livrer une vente annulée.', 'VENTE_ANNULEE', 409);
        }

        return DB::transaction(function () use ($data, $vente) {
            if (BonLivraison::where('vente_id', $vente->id)->exists()) {
                throw new MetierException('Un bon de livraison existe déjà pour cette vente (R19).', 'BON_LIVRAISON_EXISTANT', 409);
            }

            return BonLivraison::create([
                'numero' => NumeroService::generer('BL', 'bons_livraison', $vente->agence_id),
                'vente_id' => $vente->id,
                'adresse_livraison' => $data['adresse_livraison'],
                'nom_livreur' => $data['nom_livreur'] ?? null,
                'chauffeur' => $data['chauffeur'] ?? null,
                'immatriculation' => $data['immatriculation'] ?? null,
                'frais_livraison' => (int) ($data['frais_livraison'] ?? 0),
                'statut' => 'PREPARE',
            ])->load('vente');
        });
    }

    public function changerStatut(BonLivraison $bon, string $nouveauStatut, User $user): BonLivraison
    {
        $bon->load('vente');
        if (! $user->isAdmin() && $user->agence_id !== $bon->vente->agence_id) {
            throw new MetierException('Accès refusé pour cette agence.', 'ACCES_REFUSE', 403);
        }

        $attendu = self::TRANSITIONS[$bon->statut] ?? null;
        if ($attendu !== $nouveauStatut) {
            throw new MetierException(
                "Transition invalide de {$bon->statut} vers {$nouveauStatut}.",
                'TRANSITION_INVALIDE',
                409
            );
        }

        $bon->update([
            'statut' => $nouveauStatut,
            'date_livraison' => $nouveauStatut === 'LIVRE' ? now() : null,
        ]);

        return $bon->fresh('vente');
    }
}
