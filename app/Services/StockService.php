<?php

namespace App\Services;

use App\Exceptions\MetierException;
use App\Models\MouvementStock;
use App\Models\Produit;
use App\Models\Stock;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class StockService
{
    public function obtenirOuCreerVerrouille(int $produitId, int $agenceId): Stock
    {
        $stock = Stock::where('produit_id', $produitId)
            ->where('agence_id', $agenceId)
            ->lockForUpdate()
            ->first();

        if (! $stock) {
            $stock = Stock::create([
                'produit_id' => $produitId,
                'agence_id' => $agenceId,
                'quantite' => 0,
                'quantite_reservee' => 0,
            ]);

            $stock = Stock::where('id', $stock->id)->lockForUpdate()->firstOrFail();
        }

        return $stock;
    }

    public function entree(
        int $produitId,
        int $agenceId,
        int $quantite,
        string $origine,
        int $userId,
        array $meta = []
    ): MouvementStock {
        if ($quantite <= 0) {
            throw new MetierException('La quantité doit être supérieure à zéro.', 'QUANTITE_INVALIDE', 422);
        }

        if (! empty($meta['uuid'])) {
            $existant = MouvementStock::where('uuid', $meta['uuid'])->first();
            if ($existant) {
                return $existant;
            }
        }

        return DB::transaction(function () use ($produitId, $agenceId, $quantite, $origine, $userId, $meta) {
            $stock = $this->obtenirOuCreerVerrouille($produitId, $agenceId);
            $stock->quantite += $quantite;
            $stock->save();

            return $this->creerMouvement('ENTREE', $produitId, $agenceId, $quantite, $origine, $userId, $meta);
        });
    }

    public function sortie(
        int $produitId,
        int $agenceId,
        int $quantite,
        string $origine,
        int $userId,
        array $meta = [],
        ?string $champErreur = null
    ): MouvementStock {
        if ($quantite <= 0) {
            throw new MetierException('La quantité doit être supérieure à zéro.', 'QUANTITE_INVALIDE', 422);
        }

        if (! empty($meta['uuid'])) {
            $existant = MouvementStock::where('uuid', $meta['uuid'])->first();
            if ($existant) {
                return $existant;
            }
        }

        return DB::transaction(function () use ($produitId, $agenceId, $quantite, $origine, $userId, $meta, $champErreur) {
            $stock = $this->obtenirOuCreerVerrouille($produitId, $agenceId);
            $disponible = $stock->disponible();

            if ($disponible < $quantite) {
                $produit = Produit::find($produitId);
                $nom = $produit?->nom ?? "#{$produitId}";
                $errors = $champErreur ? [$champErreur => ["Disponible : {$disponible}."]] : ['quantite' => ["Disponible : {$disponible}."]];

                throw new MetierException(
                    "Stock insuffisant pour {$nom}.",
                    'STOCK_INSUFFISANT',
                    409,
                    $errors
                );
            }

            $stock->quantite -= $quantite;
            $stock->save();

            return $this->creerMouvement('SORTIE', $produitId, $agenceId, $quantite, $origine, $userId, $meta);
        });
    }

    public function reserver(int $produitId, int $agenceId, int $quantite, ?string $champErreur = null): Stock
    {
        return DB::transaction(function () use ($produitId, $agenceId, $quantite, $champErreur) {
            $stock = $this->obtenirOuCreerVerrouille($produitId, $agenceId);
            $disponible = $stock->disponible();

            if ($disponible < $quantite) {
                $produit = Produit::find($produitId);
                $nom = $produit?->nom ?? "#{$produitId}";
                $errors = $champErreur ? [$champErreur => ["Disponible : {$disponible}."]] : ['quantite' => ["Disponible : {$disponible}."]];

                throw new MetierException(
                    "Stock insuffisant pour réserver {$nom}.",
                    'STOCK_INSUFFISANT',
                    409,
                    $errors
                );
            }

            $stock->quantite_reservee += $quantite;
            $stock->save();

            return $stock;
        });
    }

    public function libererReservation(int $produitId, int $agenceId, int $quantite): Stock
    {
        return DB::transaction(function () use ($produitId, $agenceId, $quantite) {
            $stock = $this->obtenirOuCreerVerrouille($produitId, $agenceId);
            $stock->quantite_reservee = max(0, $stock->quantite_reservee - $quantite);
            $stock->save();

            return $stock;
        });
    }

    /**
     * Transfert inter-agences avec verrouillage ordonné pour éviter tout interblocage.
     */
    public function transferer(
        int $produitId,
        int $agenceSourceId,
        int $agenceDestId,
        int $quantite,
        int $userId,
        int $transfertId
    ): array {
        return DB::transaction(function () use ($produitId, $agenceSourceId, $agenceDestId, $quantite, $userId, $transfertId) {
            $agences = [$agenceSourceId, $agenceDestId];
            sort($agences);

            $verrous = [];
            foreach ($agences as $aId) {
                $verrous[$aId] = $this->obtenirOuCreerVerrouille($produitId, $aId);
            }

            $stockSource = $verrous[$agenceSourceId];
            $stockDest = $verrous[$agenceDestId];

            if ($stockSource->disponible() < $quantite) {
                $produit = Produit::find($produitId);
                throw new MetierException(
                    'Stock insuffisant dans l\'agence source pour ' . ($produit?->nom ?? "#{$produitId}") . '.',
                    'STOCK_INSUFFISANT',
                    409,
                    ['quantite' => ['Disponible : ' . $stockSource->disponible() . '.']]
                );
            }

            $stockSource->quantite -= $quantite;
            $stockSource->save();

            $stockDest->quantite += $quantite;
            $stockDest->save();

            $sortie = $this->creerMouvement('SORTIE', $produitId, $agenceSourceId, $quantite, 'TRANSFERT', $userId, [
                'transfert_id' => $transfertId,
            ]);
            $entree = $this->creerMouvement('ENTREE', $produitId, $agenceDestId, $quantite, 'TRANSFERT', $userId, [
                'transfert_id' => $transfertId,
            ]);

            return [$sortie, $entree];
        });
    }

    private function creerMouvement(
        string $type,
        int $produitId,
        int $agenceId,
        int $quantite,
        string $origine,
        int $userId,
        array $meta
    ): MouvementStock {
        return MouvementStock::create([
            'uuid' => $meta['uuid'] ?? (string) Str::uuid(),
            'produit_id' => $produitId,
            'agence_id' => $agenceId,
            'user_id' => $userId,
            'type' => $type,
            'quantite' => $quantite,
            'origine' => $origine,
            'categorie_motif' => $meta['categorie_motif'] ?? null,
            'motif' => $meta['motif'] ?? null,
            'vente_id' => $meta['vente_id'] ?? null,
            'retour_id' => $meta['retour_id'] ?? null,
            'ligne_commande_id' => $meta['ligne_commande_id'] ?? null,
            'transfert_id' => $meta['transfert_id'] ?? null,
            'date_mouvement' => $meta['date_mouvement'] ?? now(),
        ]);
    }
}
