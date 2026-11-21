<?php

namespace App\Http\Requests;

use App\Models\Role;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class StoreUtilisateurRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'nom'       => ['required', 'string', 'max:150'],
            'email'     => ['required', 'email', 'max:255', 'unique:users,email'],
            'password'  => ['required', 'string', 'min:8'],
            'role_id'   => ['required', 'integer', 'exists:roles,id'],
            'agence_id' => ['nullable', 'integer', 'exists:agences,id'],
            'actif'     => ['sometimes', 'boolean'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator) {
            $role = Role::find($this->input('role_id'));

            if ($role && $role->code !== Role::ADMIN && ! $this->filled('agence_id')) {
                $validator->errors()->add('agence_id', 'Une agence est requise pour ce rôle.');
            }
        });
    }
}