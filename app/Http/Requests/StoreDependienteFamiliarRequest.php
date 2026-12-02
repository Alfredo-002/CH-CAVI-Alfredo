<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreDependienteFamiliarRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'trabajador_id' => ['required', 'integer', 'exists:trabajadors,id'],
            'parentesco_id' => ['required', 'integer', 'exists:parentescos,id'],
            'nombre' => ['required', 'string', 'max:100'],
            'apellido_paterno' => ['required', 'string', 'max:100'],
            'apellido_materno' => ['nullable', 'string', 'max:100'],
            'sexo' => ['required', Rule::in(['hombre', 'mujer'])],
            'curp' => ['required', 'string', 'size:18'],
            'es_beneficiario' => ['sometimes', 'boolean'],
        ];
    }
}
