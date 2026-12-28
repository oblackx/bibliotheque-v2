<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;

class PasswordChangeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->connectedUser();
    }

    public function rules(): array
    {
        return [
            'mot_de_passe_actuel' => ['required', 'string'],
            'mot_de_passe' => [
                'required',
                'string',
                'min:8',
                'regex:/[a-zA-Z]/',           // au moins 1 lettre
                'regex:/[0-9]/',              // au moins 1 chiffre
                'different:mot_de_passe_actuel',
            ],
            'mot_de_passe_confirmation' => ['required', 'same:mot_de_passe'],
        ];
    }

    public function messages(): array
    {
        return [
            'mot_de_passe_actuel.required' => 'Le mot de passe actuel est requis.',
            'mot_de_passe.min' => 'Le mot de passe doit contenir au moins 8 caractères.',
            'mot_de_passe.regex' => 'Le mot de passe doit contenir au moins une lettre et un chiffre.',
            'mot_de_passe.different' => 'Le nouveau mot de passe doit différer de l\'ancien.',
            'mot_de_passe_confirmation.same' => 'La confirmation ne correspond pas.',
        ];
    }

    protected function connectedUser()
    {
        return Auth::guard('personnel')->user() ?? Auth::guard('adherent')->user();
    }
}
