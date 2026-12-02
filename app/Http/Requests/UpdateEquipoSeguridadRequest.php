<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateEquipoSeguridadRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'tipo_epp' => ['sometimes', 'required', 'string', 'max:25'],
            'talla_zapatos' => ['sometimes', 'required', 'string', 'max:5'],
            'talla_overol' => ['sometimes', 'required', 'string', 'max:5'],
            'talla_camisa' => ['sometimes', 'required', 'string', 'max:5'],
            'talla_pantalon' => ['sometimes', 'required', 'string', 'max:5'],
            'talla_chaleco' => ['sometimes', 'required', 'string', 'max:5'],
            'fecha' => ['sometimes', 'required', 'date'],
            'talla_requerida' => [
                'sometimes',
                'required',
                Rule::in(['ninguna', 'zapatos', 'overol', 'camisa', 'pantalon', 'chaleco', 'guantes']),
            ],
            'activo' => ['sometimes', 'required', 'boolean'],
        ];
    }
}
