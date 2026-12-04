<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StorePsicologiaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'trabajador_id' => ['required', 'integer', 'exists:trabajadors,id'],
            'inteligencia' => ['required', 'string', 'max:200'],
            'niveles_da' => ['required', 'string', 'max:200'],
            'personalidad' => ['required', 'string', 'max:200'],
            'competencias' => ['required', 'string', 'max:200'],
            'niveles_dan' => ['required', Rule::in(['si', 'no'])],
            'comportamiento' => ['required', 'string', 'max:50'],
            'fecha_eval' => ['required', 'date'],
        ];
    }
}
