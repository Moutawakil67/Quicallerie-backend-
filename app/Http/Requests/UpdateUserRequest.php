<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateUserRequest extends FormRequest
{
    public function authorize(): bool
    {
        return auth()->user()?->isAdmin() ?? false;
    }

    public function rules(): array
    {
        return [
            'nom' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'unique:users,email,' . $this->route('utilisateur')],
            'password' => ['nullable', 'min:8', 'confirmed'],
            'role_id' => ['required', 'integer', 'exists:roles,id'],
            'agence_id' => ['nullable', 'integer', 'exists:agences,id'],
        ];
    }

    public function messages(): array
    {
        return [
            'agence_id.required' => 'Une agence est obligatoire pour les non-administrateurs.',
        ];
    }
}