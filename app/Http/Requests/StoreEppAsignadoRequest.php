<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreEppAsignadoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'trabajador_id' => ['required', 'integer', 'exists:trabajadors,id'],
            'equipo_epp_id' => ['required', 'integer', 'exists:equipos_seguridad,id'],
            'inventario_epp_id' => [
                'required',
                'integer',
                Rule::exists('inventario_epps', 'id')
                    ->where('equipo_seguridad_id', $this->input('equipo_epp_id')),
            ],
        ];
    }
}
