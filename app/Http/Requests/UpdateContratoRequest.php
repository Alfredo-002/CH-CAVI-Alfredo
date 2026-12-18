<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateContratoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'trabajador_id' => ['sometimes', 'required', 'integer', 'exists:trabajadors,id'],
            'tipo' => ['sometimes', 'required', 'string', 'max:50'],
            'fecha_inicio' => ['sometimes', 'required', 'date'],
            'fecha_termino' => ['sometimes', 'nullable', 'date', 'after_or_equal:fecha_inicio'],
        ];
    }
}
