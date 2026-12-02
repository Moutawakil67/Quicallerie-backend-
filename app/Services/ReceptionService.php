<?php

namespace App\Services;

use App\Exceptions\MetierException;
use App\Models\Commande;
use App\Models\LigneCommande;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class ReceptionService
{
    public function __construct(private readonly StockService $stockService)
    {
    }

    public function receptionner(Commande $commande, array $lignesRecues, User $user): Commande
    {
        if (! $user->isAdmin() && $user->agence_id !== $commande->agence_id) {
            throw new MetierException('Accès refusé pour cette agence.', 'ACCES_REFUSE', 403);
        }

        return DB::transaction(function () use ($commande, $lignesRecues, $user) {
            $cmd = Commande::where('id', $commande->id)->with('lignes')->lockForUpdate()->firstOrFail();

            if ($cmd->statut === 'TOTALEMENT_LIVREE') {
                throw new MetierException('Cette commande est déjà totalement livrée.', 'COMMANDE_DEJA_LIVREE', 409);
            }

            $lignesById = $cmd->lignes->keyBy('id');

            foreach ($lignesRecues as $index => $item) {
                /** @var LigneCommande|null $ligne */
                $ligne = $lignesById->get($item['ligne_commande_id']);
                if (! $ligne) {
                    throw new MetierException('Ligne de commande introuvable.', 'LIGNE_INTROUVABLE', 422, [
                        "lignes.{$index}.ligne_commande_id" => ['Ligne invalide pour cette commande.'],
                    ]);
                }

                $quantite = (int) $item['quantite_recue'];
                $reste = $ligne->resteARecevoir();
                if ($quantite > $reste) {
                    throw new MetierException(
                        "Quantité reçue ({$quantite}) supérieure au reste à recevoir ({$reste}).",
                        'RECEPTION_DEPASSE_RESTE',
                        422,
                        ["lignes.{$index}.quantite_recue" => ["Reste à recevoir : {$reste}."]]
                    );
                }

                $ligne->quantite_recue += $quantite;
                $ligne->save();

                $this->stockService->entree(
                    $ligne->produit_id,
                    $cmd->agence_id,
                    $quantite,
                    'RECEPTION',
                    $user->id,
                    ['ligne_commande_id' => $ligne->id]
                );
            }

            $cmd->load('lignes');
            $toutesLivrees = $cmd->lignes->every(fn (LigneCommande $l) => $l->quantite_recue >= $l->quantite_commandee);
            $auMoinsUne = $cmd->lignes->some(fn (LigneCommande $l) => $l->quantite_recue > 0);

            $cmd->update([
                'statut' => $toutesLivrees ? 'TOTALEMENT_LIVREE' : ($auMoinsUne ? 'PARTIELLEMENT_LIVREE' : 'EN_ATTENTE'),
            ]);

            return $cmd->fresh(['lignes.produit', 'fournisseur', 'agence']);
        });
    }
}
