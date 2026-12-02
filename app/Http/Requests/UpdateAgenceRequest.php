<?php

namespace App\Http\Requests;

use App\Models\Agence;
use Illuminate\Foundation\Http\FormRequest;

class UpdateAgenceRequest extends FormRequest
{
    public function authorize(): bool
    {
        return auth()->user()?->isAdmin() ?? false;
    }

    public function rules(): array
    {
        /** @var Agence $agence */
        $agence = $this->route('agence');

        return [
            'nom' => ['required', 'string', 'max:120', 'unique:agences,nom,' . ($agence?->id ?? 0)],
            'adresse' => ['nullable', 'string', 'max:255'],
            'telephone' => ['nullable', 'string', 'max:30'],
            'actif' => ['boolean', 'sometimes'],
        ];
    }
}