<?php

namespace App\Http\Requests;

use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class UpdateUtilisateurRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $utilisateur = $this->route('utilisateur');

        return [
            'nom'       => ['sometimes', 'string', 'max:150'],
            'email'     => ['sometimes', 'email', 'max:255', Rule::unique('users', 'email')->ignore($utilisateur->id)],
            'password'  => ['sometimes', 'nullable', 'string', 'min:8'],
            'role_id'   => ['sometimes', 'integer', 'exists:roles,id'],
            'agence_id' => ['nullable', 'integer', 'exists:agences,id'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator) {
            $utilisateur = $this->route('utilisateur');

            $roleId = $this->input('role_id', $utilisateur->role_id);
            $role   = Role::find($roleId);

            if ($role && $role->code !== Role::ADMIN && ! $this->filled('agence_id') && ! $utilisateur->agence_id) {
                $validator->errors()->add('agence_id', 'Une agence est requise pour ce rôle.');
            }
        });
    }
}