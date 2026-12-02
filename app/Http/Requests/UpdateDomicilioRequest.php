<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateDomicilioRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'trabajador_id' => ['sometimes', 'required', 'integer', 'exists:trabajadors,id', Rule::unique('domicilios', 'trabajador_id')->ignore($this->route('domicilio'))],
            'direccion' => ['sometimes', 'required', 'string', 'max:200'],
            'colonia' => ['sometimes', 'required', 'string', 'max:100'],
            'municipio' => ['sometimes', 'required', 'string', 'max:100'],
            'cp' => ['sometimes', 'required', 'string', 'max:5'],
        ];
    }
}
