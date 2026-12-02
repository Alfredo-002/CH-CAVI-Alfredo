<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreEscolaridadRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'trabajador_id' => ['required', 'integer', 'exists:trabajadors,id'],
            'escolaridad' => ['required', 'string', 'max:100'],
            'profesion' => ['required', 'string', 'max:100'],
            'doc_profecion' => ['required', 'string', 'max:100'],
            'matricula_cp' => ['required', 'string', 'max:8'],
            'estudia' => ['required', Rule::in(['si', 'no'])],
            'estudia_algo' => ['nullable', 'string', 'max:50'],
            'becas_escolares' => ['nullable', 'string', 'max:100'],
            'grado_escolar' => ['required', 'string', 'max:100'],
        ];
    }
}
