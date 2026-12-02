<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdatePsicologiaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'trabajador_id' => ['sometimes', 'required', 'integer', 'exists:trabajadors,id'],
            'inteligencia' => ['sometimes', 'required', 'string', 'max:100'],
            'niveles_da' => ['sometimes', 'required', 'string', 'max:100'],
            'personalidad' => ['sometimes', 'required', 'string', 'max:100'],
            'competencias' => ['sometimes', 'required', 'string', 'max:100'],
            'niveles_dan' => ['sometimes', 'required', Rule::in(['si', 'no'])],
            'comportamiento' => ['sometimes', 'required', 'string', 'max:50'],
            'fecha_eval' => ['sometimes', 'required', 'date'],
        ];
    }
}
