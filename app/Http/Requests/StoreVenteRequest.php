<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreVenteRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'uuid' => ['nullable', 'uuid'],
            'agence_id' => ['nullable', 'integer', 'exists:agences,id'],
            'client_id' => ['nullable', 'integer', 'exists:clients,id'],
            'remise_id' => ['nullable', 'integer', 'exists:remises,id'],
            'devis_id' => ['nullable', 'integer', 'exists:devis,id'],
            'reservation_id' => ['nullable', 'integer', 'exists:reservations,id'],
            'mode_paiement' => ['required', 'in:ESPECES,MOBILE_MONEY,CREDIT'],
            'reference_mobile_money' => ['nullable', 'string', 'max:60'],
            'date_echeance' => ['nullable', 'date'],
            'lignes' => ['required', 'array', 'min:1'],
            'lignes.*.produit_id' => ['required', 'integer', 'exists:produits,id'],
            'lignes.*.quantite' => ['required', 'integer', 'min:1'],
            'lignes.*.type_prix' => ['nullable', 'in:DETAIL,GROS'],
        ];
    }
}
