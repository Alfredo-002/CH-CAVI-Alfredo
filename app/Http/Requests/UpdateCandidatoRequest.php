<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateCandidatoRequest extends FormRequest
{
    public function authorize(): bool { return true; }

    public function rules(): array
    {
        $candidato = $this->route('candidato');

        return [
            'nombre' => ['sometimes', 'required', 'string', 'max:100'],
            'apellido_paterno' => ['sometimes', 'required', 'string', 'max:100'],
            'apellido_materno' => ['sometimes', 'nullable', 'string', 'max:100'],
            'sexo' => ['sometimes', 'required', Rule::in(['hombre', 'mujer'])],
            'curp' => ['sometimes', 'nullable', 'string', 'size:18', Rule::unique('candidatos', 'curp')->ignore($candidato)],
            'rfc' => ['sometimes', 'nullable', 'string', 'max:13'],
            'telefono' => ['sometimes', 'nullable', 'string', 'max:20'],
            'correo' => ['sometimes', 'nullable', 'email', 'max:150', Rule::unique('candidatos', 'correo')->ignore($candidato)],
        ];
    }
}
