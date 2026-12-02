<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateProduitRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $produit = $this->route('produit');
        $prixDetail = $this->input('prix_detail', $produit?->prix_detail ?? 0);

        return [
            'nom' => ['sometimes', 'string', 'max:160', Rule::unique('produits', 'nom')->ignore($produit?->id)],
            'description' => ['nullable', 'string'],
            'prix_detail' => ['sometimes', 'integer', 'min:0'],
            'prix_gros' => ['sometimes', 'integer', 'min:0', 'lte:' . $prixDetail],
            'stock_minimum' => ['sometimes', 'integer', 'min:0'],
            'actif' => ['sometimes', 'boolean'],
            'categorie_id' => ['sometimes', 'integer', 'exists:categories,id'],
        ];
    }

    public function messages(): array
    {
        return [
            'prix_gros.lte' => 'Le prix gros doit être inférieur ou égal au prix détail (R9).',
        ];
    }
}
