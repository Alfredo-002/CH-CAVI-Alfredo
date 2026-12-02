<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateEquipoAsignadoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'equipo_electronico_id' => ['sometimes', 'required', 'integer', 'exists:equipos_electronicos,id'],
            'trabajador_id' => ['sometimes', 'required', 'integer', 'exists:trabajadors,id'],
            'fecha_alta' => ['sometimes', 'required', 'date'],
            'fecha_baja' => ['sometimes', 'nullable', 'date'],
        ];
    }
}
