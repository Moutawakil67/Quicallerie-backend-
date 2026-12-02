<?php

namespace App\Services;

use App\Exceptions\MetierException;
use App\Models\TransfertStock;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class TransfertService
{
    public function __construct(private readonly StockService $stockService)
    {
    }

    public function creer(array $data, User $user): TransfertStock
    {
        $sourceId = $user->isAdmin() ? (int) ($data['agence_source_id'] ?? 0) : (int) $user->agence_id;
        $destId = (int) $data['agence_destination_id'];

        if ($sourceId <= 0) {
            throw new MetierException('L\'agence source est obligatoire.', 'AGENCE_REQUISE', 422);
        }

        if ($sourceId === $destId) {
            throw new MetierException('L\'agence destination doit être différente de l\'agence source.', 'MEME_AGENCE', 422, [
                'agence_destination_id' => ['Doit être différente de l\'agence source.'],
            ]);
        }

        // R14 : le stock n'est pas modifié à la création
        return TransfertStock::create([
            'numero' => NumeroService::generer('T', 'transferts_stock', $sourceId),
            'produit_id' => $data['produit_id'],
            'agence_source_id' => $sourceId,
            'agence_destination_id' => $destId,
            'quantite' => (int) $data['quantite'],
            'initie_par_user_id' => $user->id,
            'statut' => 'EN_ATTENTE',
            'date_envoi' => now(),
        ])->load(['produit', 'agenceSource', 'agenceDestination']);
    }

    public function valider(TransfertStock $transfert, User $user): TransfertStock
    {
        if (! $user->isAdmin() && $user->agence_id !== $transfert->agence_destination_id) {
            throw new MetierException('Seul le responsable de l\'agence destinataire peut valider ce transfert (R14).', 'ACCES_REFUSE', 403);
        }

        return DB::transaction(function () use ($transfert, $user) {
            $t = TransfertStock::where('id', $transfert->id)->lockForUpdate()->firstOrFail();

            if ($t->statut !== 'EN_ATTENTE') {
                throw new MetierException('Ce transfert a déjà été traité.', 'TRANSITION_INVALIDE', 409);
            }

            $this->stockService->transferer(
                $t->produit_id,
                $t->agence_source_id,
                $t->agence_destination_id,
                $t->quantite,
                $user->id,
                $t->id
            );

            $t->update([
                'statut' => 'VALIDE',
                'valide_par_user_id' => $user->id,
                'date_reception' => now(),
            ]);

            JournalService::enregistrer(
                'transfert.valider',
                'transferts_stock',
                $t->id,
                ['numero' => $t->numero, 'quantite' => $t->quantite],
                $t->agence_destination_id
            );

            return $t->fresh(['produit', 'agenceSource', 'agenceDestination', 'validePar']);
        });
    }

    public function annuler(TransfertStock $transfert, User $user): TransfertStock
    {
        if (! $user->isAdmin() && $user->agence_id !== $transfert->agence_source_id) {
            throw new MetierException('Seule l\'agence source ou l\'administrateur peut annuler ce transfert.', 'ACCES_REFUSE', 403);
        }

        return DB::transaction(function () use ($transfert) {
            $t = TransfertStock::where('id', $transfert->id)->lockForUpdate()->firstOrFail();

            if ($t->statut !== 'EN_ATTENTE') {
                throw new MetierException('Ce transfert ne peut plus être annulé.', 'TRANSITION_INVALIDE', 409);
            }

            $t->update(['statut' => 'ANNULE']);

            JournalService::enregistrer(
                'transfert.annuler',
                'transferts_stock',
                $t->id,
                ['numero' => $t->numero],
                $t->agence_source_id
            );

            return $t->fresh(['produit', 'agenceSource', 'agenceDestination']);
        });
    }
}
