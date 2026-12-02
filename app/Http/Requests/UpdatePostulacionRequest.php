<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdatePostulacionRequest extends FormRequest
{
    public function authorize(): bool { return true; }

    public function rules(): array
    {
        $postulacion = $this->route('postulacion');
        $candidatoId = $this->input('candidato_id', $postulacion?->candidato_id);
        $vacanteId = $this->input('vacante_id', $postulacion?->vacante_id);

        return [
            'candidato_id' => ['sometimes', 'required', 'integer', 'exists:candidatos,id'],
            'vacante_id' => [
                'sometimes',
                'required',
                'integer',
                'exists:vacantes,id',
                Rule::unique('postulaciones')
                    ->where(fn ($query) => $query->where('candidato_id', $candidatoId))
                    ->ignore($postulacion),
            ],
            'estado' => ['sometimes', 'required', Rule::in(['recibido', 'revision', 'entrevista', 'seleccionado', 'rechazado'])],
            'fecha_postulacion' => ['sometimes', 'required', 'date'],
            'observaciones' => ['sometimes', 'nullable', 'string'],
        ];
    }
}
