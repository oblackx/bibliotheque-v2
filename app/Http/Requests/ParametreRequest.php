<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ParametreRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'cle' => ['required', 'string', 'max:100', Rule::unique('parametres')->ignore($this->parametre)],
            'valeur' => ['required', 'string'],
        ];
    }

    public function withValidator($validator)
    {
        $validator->after(function ($validator) {
            $bornes = [
                'max_emprunts' => [1, 10],
                'delai_retrait_heures' => [1, 168],
                'seuil_retard_leger_jours' => [1, 30],
                'duree_exclusion_jours' => [1, 365],
                'nb_prolongations' => [0, 3],
                'duree_prolongation_jours' => [1, 30],
            ];
            $cle = $this->input('cle');
            $valeur = $this->input('valeur');
            if (isset($bornes[$cle]) && is_numeric($valeur)) {
                [$min, $max] = $bornes[$cle];
                if ($valeur < $min || $valeur > $max) {
                    $validator->errors()->add('valeur', "La valeur de « $cle » doit être comprise entre $min et $max (SEC-16).");
                }
            }
        });
    }
}
