<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class AdherentStoreRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'nom' => ['required', 'string', 'max:255'],
            'prenom' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:adherents,email'],
            'mot_de_passe' => ['required', 'string', 'min:8'],
            'telephone' => ['nullable', 'string', 'max:50'],
            'adresse' => ['nullable', 'string'],
            'date_adhesion' => ['nullable', 'date'],
            'numero_adherent' => ['nullable', 'string', 'max:50', 'unique:adherents,numero_adherent'],
        ];
    }
}
