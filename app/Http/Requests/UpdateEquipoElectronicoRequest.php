<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateEquipoElectronicoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'obra_id' => ['sometimes', 'required', 'integer', 'exists:obras,id'],
            'act_ina' => ['sometimes', 'required', 'string', 'max:15'],
            'marca' => ['sometimes', 'required', 'string', 'max:20'],
            'modelo' => ['sometimes', 'required', 'string', 'max:30'],
            'no_serie' => ['sometimes', 'required', 'string', 'max:50'],
            'procesador' => ['sometimes', 'required', 'string', 'max:50'],
            'color' => ['sometimes', 'required', 'string', 'max:15'],
            'hd' => ['sometimes', 'required', 'string', 'max:15'],
            'ram' => ['sometimes', 'required', 'string', 'max:15'],
            'os' => ['sometimes', 'required', 'string', 'max:50'],
            'fecha_alta' => ['sometimes', 'required', 'date'],
            'foto' => ['sometimes', 'nullable', 'string', 'max:300'],
            'costos' => ['sometimes', 'required', 'numeric', 'decimal:0', 'between:-9999999999,9999999999'],
            'tipo_dispositivo' => ['sometimes', 'required', 'string', 'max:50'],
        ];
    }
}
