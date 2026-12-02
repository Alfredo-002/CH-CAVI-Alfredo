<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StorePostulacionRequest extends FormRequest
{
    public function authorize(): bool { return true; }

    public function rules(): array
    {
        return [
            'candidato_id' => ['required', 'integer', 'exists:candidatos,id'],
            'vacante_id' => [
                'required',
                'integer',
                'exists:vacantes,id',
                Rule::unique('postulaciones', 'vacante_id')->where(
                    fn ($query) => $query->where('candidato_id', $this->input('candidato_id'))
                ),
            ],
            'estado' => ['required', Rule::in(['recibido', 'revision', 'entrevista', 'seleccionado', 'rechazado'])],
            'fecha_postulacion' => ['required', 'date'],
            'observaciones' => ['nullable', 'string'],
        ];
    }
}
