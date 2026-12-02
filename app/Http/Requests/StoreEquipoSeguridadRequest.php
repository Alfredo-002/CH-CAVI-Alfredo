<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreEquipoSeguridadRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'tipo_epp' => ['required', 'string', 'max:25'],
            'talla_zapatos' => ['required', 'string', 'max:5'],
            'talla_overol' => ['required', 'string', 'max:5'],
            'talla_camisa' => ['required', 'string', 'max:5'],
            'talla_pantalon' => ['required', 'string', 'max:5'],
            'talla_chaleco' => ['required', 'string', 'max:5'],
            'fecha' => ['required', 'date'],
            'talla_requerida' => [
                'required',
                Rule::in(['ninguna', 'zapatos', 'overol', 'camisa', 'pantalon', 'chaleco', 'guantes']),
            ],
        ];
    }
}
