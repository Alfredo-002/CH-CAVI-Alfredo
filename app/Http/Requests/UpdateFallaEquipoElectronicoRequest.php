<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateFallaEquipoElectronicoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'equipo_electronico_id' => ['sometimes', 'required', 'integer', 'exists:equipos_electronicos,id'],
            'falla' => ['sometimes', 'required', 'string', 'max:50'],
            'descripcion' => ['sometimes', 'required', 'string'],
            'fecha' => ['sometimes', 'required', 'date'],
        ];
    }
}
