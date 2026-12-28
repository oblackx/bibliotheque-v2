<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ReservationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'livre_id' => ['required', 'exists:livres,id'],
            'date_limite_retrait' => ['required', 'date', 'after:now'],
        ];
    }
}
