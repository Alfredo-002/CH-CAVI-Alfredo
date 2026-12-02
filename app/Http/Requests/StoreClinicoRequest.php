<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreClinicoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'trabajador_id' => ['required', 'integer', 'exists:trabajadors,id'],
            'tipo_examen' => ['required', 'string', 'max:100'],
            'fecha_evaluacion' => ['required', 'date'],
            'peso' => ['required', 'numeric', 'between:-999999.99,999999.99'],
            'talla' => ['required', 'numeric', 'between:-999.99,999.99'],
            'imc' => ['required', 'numeric', 'between:-999.99,999.99'],
            'tas' => ['required', 'string', 'max:50'],
            'tad' => ['required', 'string', 'max:50'],
            'glucosa' => ['required', 'numeric', 'between:-999999.99,999999.99'],
            'colesterol' => ['required', 'numeric', 'between:-999999.99,999999.99'],
            'trigliceridos' => ['required', 'numeric', 'between:-999999.99,999999.99'],
            'urea' => ['required', 'numeric', 'between:-999999.99,999999.99'],
            'hemoglobina' => ['required', 'numeric', 'between:-999999.99,999999.99'],
            'usa_lentes' => ['required', 'boolean'],
            'disminucion_visual' => ['required', 'boolean'],
            'alergias' => ['required', 'boolean'],
            'tipo_alergias' => ['nullable', 'string', 'max:50'],
            'caso_especial' => ['nullable', 'string', 'max:100'],
            'descripcion_caso' => ['required', 'boolean'],
            'apto_ta' => ['required', 'boolean'],
            'apto_er' => ['required', 'boolean'],
            'apto_ec' => ['required', 'boolean'],
            'apto_cm' => ['required', 'boolean'],
            'apto_v' => ['required', 'boolean'],
            'apto_cs' => ['required', 'boolean'],
            'radiografia' => ['nullable', 'string'],
            'descripcion' => ['nullable', 'string'],
        ];
    }
}
