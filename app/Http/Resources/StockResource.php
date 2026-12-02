<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class StockResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $stockMin = $this->produit?->stock_minimum ?? 0;

        return [
            'id' => $this->id,
            'produit_id' => $this->produit_id,
            'agence_id' => $this->agence_id,
            'quantite' => $this->quantite,
            'quantite_reservee' => $this->quantite_reservee,
            'quantite_disponible' => $this->disponible(),
            'alerte_stock_bas' => $this->quantite < $stockMin,
            'en_rupture' => $this->quantite === 0,
            'produit' => $this->whenLoaded('produit', fn () => [
                'id' => $this->produit->id,
                'nom' => $this->produit->nom,
                'stock_minimum' => $this->produit->stock_minimum,
                'prix_detail' => $this->produit->prix_detail,
                'prix_gros' => $this->produit->prix_gros,
            ]),
            'agence' => $this->whenLoaded('agence', fn () => [
                'id' => $this->agence->id,
                'nom' => $this->agence->nom,
            ]),
        ];
    }
}
