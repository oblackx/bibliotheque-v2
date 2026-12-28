<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class AdherentUpdateRequest extends FormRequest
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
            'email' => ['required', 'email', 'max:255', Rule::unique('adherents')->ignore($this->adherent)],
            'telephone' => ['nullable', 'string', 'max:50'],
            'adresse' => ['nullable', 'string'],
            'date_adhesion' => ['nullable', 'date'],
            'numero_adherent' => ['nullable', 'string', 'max:50', Rule::unique('adherents')->ignore($this->adherent)],
            // SEC-14 : pas de role / statut / actif / doit_changer_mdp / mot_de_passe depuis le profil
        ];
    }
}
