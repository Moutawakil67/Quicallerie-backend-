<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class AgenceResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return $this->getRawData();
    }

    protected function getRawData(): array
    {
        return [
            'id'       => $this->id,
            'nom'      => $this->nom,
            'adresse'  => $this->adresse,
            'telephone' => $this->telephone,
            'actif'    => $this->actif,
            'created_at' => $this->created_at?->toISOString(),
            'updated_at' => $this->updated_at?->toISOString(),
        ];
    }
}