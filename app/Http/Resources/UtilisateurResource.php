<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class UtilisateurResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id'                 => $this->id,
            'nom'                => $this->nom,
            'email'              => $this->email,
            'actif'              => $this->actif,
            'derniere_connexion' => $this->derniere_connexion?->toISOString(),
            'role'               => $this->whenLoaded('role', fn () => [
                'id'      => $this->role->id,
                'code'    => $this->role->code,
                'libelle' => $this->role->libelle,
            ]),
            'agence'             => $this->whenLoaded('agence', fn () => $this->agence
                ? ['id' => $this->agence->id, 'nom' => $this->agence->nom]
                : null),
        ];
    }
}