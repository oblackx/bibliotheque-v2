<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class EmpruntRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'adherent_id' => ['required', 'exists:adherents,id'],
            'exemplaire_id' => ['required', 'exists:exemplaires,id'],
            'type' => ['required', Rule::in(['guichet', 'reservation'])],
            'date_emprunt' => ['required', 'date'],
            'date_retour_prevue' => ['required', 'date', 'after_or_equal:date_emprunt'],
        ];
    }
}
