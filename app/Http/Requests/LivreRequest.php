<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class LivreRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'titre' => ['required', 'string', 'max:255'],
            'cote' => ['required', 'string', 'max:100', Rule::unique('livres')->ignore($this->livre)],
            'isbn' => ['nullable', 'string', 'max:50', Rule::unique('livres')->ignore($this->livre)],
            'editeur' => ['nullable', 'string', 'max:255'],
            'annee' => ['nullable', 'integer', 'min:1000', 'max:2100'],
            'categorie_id' => ['required', 'exists:categories,id'],
            'auteur_ids' => ['nullable', 'array'],
            'auteur_ids.*' => ['exists:auteurs,id'],
        ];
    }
}
