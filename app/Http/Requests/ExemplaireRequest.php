<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ExemplaireRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'livre_id' => ['required', 'exists:livres,id'],
            'code_barre' => ['required', 'string', 'max:100', Rule::unique('exemplaires')->ignore($this->exemplaire)],
            'etat' => ['required', Rule::in(['neuf', 'bon', 'abime'])],
            'statut' => ['required', Rule::in(['disponible', 'emprunte', 'reserve', 'perdu'])],
        ];
    }
}
