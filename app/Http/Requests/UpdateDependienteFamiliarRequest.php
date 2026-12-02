<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateDependienteFamiliarRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'trabajador_id' => ['sometimes', 'required', 'integer', 'exists:trabajadors,id'],
            'parentesco_id' => ['sometimes', 'required', 'integer', 'exists:parentescos,id'],
            'nombre' => ['sometimes', 'required', 'string', 'max:100'],
            'apellido_paterno' => ['sometimes', 'required', 'string', 'max:100'],
            'apellido_materno' => ['sometimes', 'nullable', 'string', 'max:100'],
            'sexo' => ['sometimes', 'required', Rule::in(['hombre', 'mujer'])],
            'curp' => ['sometimes', 'required', 'string', 'size:18'],
            'es_beneficiario' => ['sometimes', 'boolean'],
        ];
    }
}
