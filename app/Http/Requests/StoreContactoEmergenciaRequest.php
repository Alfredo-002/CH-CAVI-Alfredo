<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreContactoEmergenciaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'trabajador_id' => ['required', 'integer', 'exists:trabajadors,id'],
            'parentesco_id' => ['required', 'integer', 'exists:parentescos,id'],
            'emergencia_c' => ['required', 'string', 'max:50'],
            'telefono_emergencia' => ['required', 'string', 'max:50'],
        ];
    }
}
