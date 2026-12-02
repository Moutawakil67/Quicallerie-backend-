<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreProduitRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'nom' => ['required', 'string', 'max:160', 'unique:produits,nom'],
            'description' => ['nullable', 'string'],
            'prix_detail' => ['required', 'integer', 'min:0'],
            'prix_gros' => ['required', 'integer', 'min:0', 'lte:prix_detail'],
            'stock_minimum' => ['nullable', 'integer', 'min:0'],
            'actif' => ['sometimes', 'boolean'],
            'categorie_id' => ['required', 'integer', 'exists:categories,id'],
            'quantite_initial' => ['nullable', 'integer', 'min:0'],
            'agence_id' => ['nullable', 'integer', 'exists:agences,id'],
        ];
    }

    public function messages(): array
    {
        return [
            'prix_gros.lte' => 'Le prix gros doit être inférieur ou égal au prix détail (R9).',
        ];
    }
}
