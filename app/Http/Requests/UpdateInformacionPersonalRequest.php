<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateInformacionPersonalRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'trabajador_id' => ['sometimes', 'required', 'integer', 'exists:trabajadors,id', Rule::unique('informacion_personal', 'trabajador_id')->ignore($this->route('informacionPersonal'))],
            'estado_civil_id' => ['sometimes', 'required', 'integer', 'exists:estado_civils,id'],
            'nombre_conyuge' => ['sometimes', 'nullable', 'string', 'max:100'],
            'celular' => ['sometimes', 'nullable', 'string', 'max:20'],
            'telefono' => ['sometimes', 'nullable', 'string', 'max:20'],
            'correo' => ['sometimes', 'nullable', 'string', 'max:100'],
            'licencia_conducir' => ['sometimes', 'boolean'],
            'tipo_licencia' => ['sometimes', 'nullable', 'string', 'max:50'],
        ];
    }
}
