<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreInformacionPersonalRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'trabajador_id' => ['required', 'integer', 'exists:trabajadors,id', Rule::unique('informacion_personal', 'trabajador_id')],
            'estado_civil_id' => ['required', 'integer', 'exists:estado_civils,id'],
            'nombre_conyuge' => ['nullable', 'string', 'max:100'],
            'celular' => ['nullable', 'string', 'max:20'],
            'telefono' => ['nullable', 'string', 'max:20'],
            'correo' => ['nullable', 'string', 'max:100'],
            'licencia_conducir' => ['sometimes', 'boolean'],
            'tipo_licencia' => ['nullable', 'string', 'max:50'],
        ];
    }
}
