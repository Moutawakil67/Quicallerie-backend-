<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class VenteResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'uuid' => $this->uuid,
            'numero' => $this->numero,
            'agence_id' => $this->agence_id,
            'user_id' => $this->user_id,
            'client_id' => $this->client_id,
            'remise_id' => $this->remise_id,
            'devis_id' => $this->devis_id,
            'reservation_id' => $this->reservation_id,
            'date_vente' => $this->date_vente?->toISOString(),
            'montant_brut' => $this->montant_brut,
            'montant_remise' => $this->montant_remise,
            'montant_total' => $this->montant_total,
            'mode_paiement' => $this->mode_paiement,
            'reference_mobile_money' => $this->reference_mobile_money,
            'date_echeance' => $this->date_echeance?->toDateString(),
            'statut' => $this->statut,
            'motif_annulation' => $this->motif_annulation,
            'annulee_at' => $this->annulee_at?->toISOString(),
            'client' => $this->whenLoaded('client', fn () => $this->client ? [
                'id' => $this->client->id,
                'nom' => $this->client->nom,
                'telephone' => $this->client->telephone,
            ] : null),
            'agence' => $this->whenLoaded('agence', fn () => [
                'id' => $this->agence->id,
                'nom' => $this->agence->nom,
            ]),
            'lignes' => $this->whenLoaded('lignes', fn () => $this->lignes->map(fn ($l) => [
                'id' => $l->id,
                'produit_id' => $l->produit_id,
                'produit' => $l->relationLoaded('produit') ? $l->produit?->nom : null,
                'quantite' => $l->quantite,
                'prix_unitaire' => $l->prix_unitaire,
                'type_prix' => $l->type_prix,
                'montant_ligne' => $l->montant_ligne,
            ])),
            'paiements' => $this->whenLoaded('paiements'),
        ];
    }
}
