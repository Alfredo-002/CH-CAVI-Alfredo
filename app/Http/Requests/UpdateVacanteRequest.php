<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateVacanteRequest extends FormRequest
{
    public function authorize(): bool { return true; }

    public function rules(): array
    {
        return [
            'puesto_id' => ['sometimes', 'required', 'integer', 'exists:puestos,id'],
            'departamento_id' => ['sometimes', 'required', 'integer', 'exists:departamentos,id'],
            'gerencia_id' => ['sometimes', 'required', 'integer', 'exists:gerencias,id'],
            'obra_id' => ['sometimes', 'required', 'integer', 'exists:obras,id'],
            'titulo' => ['sometimes', 'required', 'string', 'max:150'],
            'descripcion' => ['sometimes', 'nullable', 'string'],
            'cantidad_vacantes' => ['sometimes', 'required', 'integer', 'min:1'],
            'fecha_apertura' => ['sometimes', 'required', 'date'],
            'fecha_cierre' => ['sometimes', 'nullable', 'date', 'after_or_equal:fecha_apertura'],
            'estado' => ['sometimes', 'required', Rule::in(['abierta', 'cubierta', 'cancelada'])],
        ];
    }

    public function withValidator($validator): void
    {
        $validator->after(function ($validator) {
            $vacante = $this->route('vacante');
            $apertura = $this->input('fecha_apertura', $vacante?->fecha_apertura?->format('Y-m-d'));
            $cierre = $this->has('fecha_cierre') ? $this->input('fecha_cierre') : $vacante?->fecha_cierre?->format('Y-m-d');

            if ($apertura && $cierre && strtotime($cierre) < strtotime($apertura)) {
                $validator->errors()->add('fecha_cierre', 'La fecha de cierre no puede ser anterior a la fecha de apertura.');
            }
        });
    }
}
