<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateEscolaridadRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'trabajador_id' => ['sometimes', 'required', 'integer', 'exists:trabajadors,id'],
            'escolaridad' => ['sometimes', 'required', 'string', 'max:100'],
            'profesion' => ['sometimes', 'required', 'string', 'max:100'],
            'doc_profecion' => ['sometimes', 'required', 'string', 'max:100'],
            'matricula_cp' => ['sometimes', 'required', 'string', 'max:8'],
            'estudia' => ['sometimes', 'required', Rule::in(['si', 'no'])],
            'estudia_algo' => ['sometimes', 'nullable', 'string', 'max:50'],
            'becas_escolares' => ['sometimes', 'nullable', 'string', 'max:100'],
            'grado_escolar' => ['sometimes', 'required', 'string', 'max:100'],
        ];
    }
}
