<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreEquipoAsignadoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'equipo_electronico_id' => ['required', 'integer', 'exists:equipos_electronicos,id'],
            'trabajador_id' => ['required', 'integer', 'exists:trabajadors,id'],
            'fecha_alta' => ['required', 'date'],
            'fecha_baja' => ['nullable', 'date'],
        ];
    }
}
