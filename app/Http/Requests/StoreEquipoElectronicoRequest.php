<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreEquipoElectronicoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'obra_id' => ['required', 'integer', 'exists:obras,id'],
            'act_ina' => ['required', 'string', 'max:15'],
            'marca' => ['required', 'string', 'max:20'],
            'modelo' => ['required', 'string', 'max:30'],
            'no_serie' => ['required', 'string', 'max:50'],
            'procesador' => ['required', 'string', 'max:50'],
            'color' => ['required', 'string', 'max:15'],
            'hd' => ['required', 'string', 'max:15'],
            'ram' => ['required', 'string', 'max:15'],
            'os' => ['required', 'string', 'max:50'],
            'fecha_alta' => ['required', 'date'],
            'foto' => ['nullable', 'string', 'max:300'],
            'costos' => ['required', 'numeric', 'decimal:0', 'between:-9999999999,9999999999'],
            'tipo_dispositivo' => ['required', 'string', 'max:50'],
        ];
    }
}
