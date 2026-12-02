<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreVacanteRequest extends FormRequest
{
    public function authorize(): bool { return true; }

    public function rules(): array
    {
        return [
            'puesto_id' => ['required', 'integer', 'exists:puestos,id'],
            'departamento_id' => ['required', 'integer', 'exists:departamentos,id'],
            'gerencia_id' => ['required', 'integer', 'exists:gerencias,id'],
            'obra_id' => ['required', 'integer', 'exists:obras,id'],
            'titulo' => ['required', 'string', 'max:150'],
            'descripcion' => ['nullable', 'string'],
            'cantidad_vacantes' => ['required', 'integer', 'min:1'],
            'fecha_apertura' => ['required', 'date'],
            'fecha_cierre' => ['nullable', 'date', 'after_or_equal:fecha_apertura'],
            'estado' => ['required', Rule::in(['abierta', 'cubierta', 'cancelada'])],
        ];
    }

    public function withValidator($validator): void
    {
        $validator->after(function ($validator) {
            if ($this->filled('fecha_apertura') && $this->filled('fecha_cierre')
                && $this->date('fecha_cierre')->lt($this->date('fecha_apertura'))) {
                $validator->errors()->add('fecha_cierre', 'La fecha de cierre no puede ser anterior a la fecha de apertura.');
            }
        });
    }
}
