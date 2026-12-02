<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateContactoEmergenciaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'trabajador_id' => ['sometimes', 'required', 'integer', 'exists:trabajadors,id'],
            'parentesco_id' => ['sometimes', 'required', 'integer', 'exists:parentescos,id'],
            'emergencia_c' => ['sometimes', 'required', 'string', 'max:50'],
            'telefono_emergencia' => ['sometimes', 'required', 'string', 'max:50'],
        ];
    }
}
