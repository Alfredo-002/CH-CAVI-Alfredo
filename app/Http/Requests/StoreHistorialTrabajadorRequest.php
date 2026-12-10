<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreHistorialTrabajadorRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'trabajador_id' => ['required', 'integer', 'exists:trabajadors,id'],
            'departamento_id' => ['required', 'integer', Rule::exists('departamentos', 'id')->where('activo', true)],
            'obra_id' => ['required', 'integer', Rule::exists('obras', 'id')->where('activo', true)],
            'puesto_id' => ['required', 'integer', Rule::exists('puestos', 'id')->where('activo', true)],
            'gerencia_trabajador_id' => ['required', 'integer', 'exists:gerencia_trabajadores,id'],
            'fecha_inicio' => ['required', 'date'],
            'fecha_fin' => ['nullable', 'date'],
            'salario_base' => ['required', 'numeric', 'between:-99999999.99,99999999.99'],
            'salario_diario' => ['required', 'numeric', 'between:-99999999.99,99999999.99'],
            'registro_patronal' => ['required', 'string', 'max:100'],
            'activo' => ['required', 'boolean'],
            'correo_laboral' => ['nullable', 'string', 'max:100'],
        ];
    }
}
