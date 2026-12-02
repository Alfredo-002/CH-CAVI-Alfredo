<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreFallaEquipoElectronicoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'equipo_electronico_id' => ['required', 'integer', 'exists:equipos_electronicos,id'],
            'falla' => ['required', 'string', 'max:50'],
            'descripcion' => ['required', 'string'],
            'fecha' => ['required', 'date'],
        ];
    }
}
