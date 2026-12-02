<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreDomicilioRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'trabajador_id' => ['required', 'integer', 'exists:trabajadors,id', Rule::unique('domicilios', 'trabajador_id')],
            'direccion' => ['required', 'string', 'max:200'],
            'colonia' => ['required', 'string', 'max:100'],
            'municipio' => ['required', 'string', 'max:100'],
            'cp' => ['required', 'string', 'max:5'],
        ];
    }
}
