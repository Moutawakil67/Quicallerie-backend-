<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ProduitResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'nom' => $this->nom,
            'description' => $this->description,
            'prix_detail' => $this->prix_detail,
            'prix_gros' => $this->prix_gros,
            'stock_minimum' => $this->stock_minimum,
            'actif' => $this->actif,
            'categorie_id' => $this->categorie_id,
            'categorie' => $this->whenLoaded('categorie', fn () => [
                'id' => $this->categorie->id,
                'nom' => $this->categorie->nom,
            ]),
            'stocks' => $this->whenLoaded('stocks', fn () => StockResource::collection($this->stocks)),
        ];
    }
}
