<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateClinicoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'trabajador_id' => ['sometimes', 'required', 'integer', 'exists:trabajadors,id'],
            'tipo_examen' => ['sometimes', 'required', 'string', 'max:100'],
            'fecha_evaluacion' => ['sometimes', 'required', 'date'],
            'peso' => ['sometimes', 'required', 'numeric', 'between:-999999.99,999999.99'],
            'talla' => ['sometimes', 'required', 'numeric', 'between:-999.99,999.99'],
            'imc' => ['sometimes', 'required', 'numeric', 'between:-999.99,999.99'],
            'tas' => ['sometimes', 'required', 'string', 'max:50'],
            'tad' => ['sometimes', 'required', 'string', 'max:50'],
            'glucosa' => ['sometimes', 'required', 'numeric', 'between:-999999.99,999999.99'],
            'colesterol' => ['sometimes', 'required', 'numeric', 'between:-999999.99,999999.99'],
            'trigliceridos' => ['sometimes', 'required', 'numeric', 'between:-999999.99,999999.99'],
            'urea' => ['sometimes', 'required', 'numeric', 'between:-999999.99,999999.99'],
            'hemoglobina' => ['sometimes', 'required', 'numeric', 'between:-999999.99,999999.99'],
            'usa_lentes' => ['sometimes', 'required', 'boolean'],
            'disminucion_visual' => ['sometimes', 'required', 'boolean'],
            'alergias' => ['sometimes', 'required', 'boolean'],
            'tipo_alergias' => ['sometimes', 'nullable', 'string', 'max:50'],
            'caso_especial' => ['sometimes', 'nullable', 'string', 'max:100'],
            'descripcion_caso' => ['sometimes', 'required', 'boolean'],
            'apto_ta' => ['sometimes', 'required', 'boolean'],
            'apto_er' => ['sometimes', 'required', 'boolean'],
            'apto_ec' => ['sometimes', 'required', 'boolean'],
            'apto_cm' => ['sometimes', 'required', 'boolean'],
            'apto_v' => ['sometimes', 'required', 'boolean'],
            'apto_cs' => ['sometimes', 'required', 'boolean'],
            'radiografia' => ['sometimes', 'nullable', 'string'],
            'descripcion' => ['sometimes', 'nullable', 'string'],
        ];
    }
}
