<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SanctionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'adherent_id' => ['required', 'exists:adherents,id'],
            'emprunt_id' => ['nullable', 'exists:emprunts,id'],
            'type' => ['required', Rule::in(['avertissement', 'exclusion'])],
            'date_debut' => ['required', 'date'],
            'date_fin' => ['nullable', 'date', 'after_or_equal:date_debut'],
            'motif' => ['required', 'string', 'max:1000'],
        ];
    }
}
