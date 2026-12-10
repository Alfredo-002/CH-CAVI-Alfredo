<?php

namespace App\Http\Requests;

use App\Models\HistorialTrabajador;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Validation\Rule;

class UpdateHistorialTrabajadorRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $historial = $this->route('historialTrabajador');

        return [
            'trabajador_id' => ['sometimes', 'required', 'integer', 'exists:trabajadors,id'],
            'departamento_id' => $this->catalogRules('departamentos', $historial, 'departamento_id'),
            'obra_id' => $this->catalogRules('obras', $historial, 'obra_id'),
            'puesto_id' => $this->catalogRules('puestos', $historial, 'puesto_id'),
            'gerencia_trabajador_id' => ['sometimes', 'required', 'integer', 'exists:gerencia_trabajadores,id'],
            'fecha_inicio' => ['sometimes', 'required', 'date'],
            'fecha_fin' => ['sometimes', 'nullable', 'date'],
            'salario_base' => ['sometimes', 'required', 'numeric', 'between:-99999999.99,99999999.99'],
            'salario_diario' => ['sometimes', 'required', 'numeric', 'between:-99999999.99,99999999.99'],
            'registro_patronal' => ['sometimes', 'required', 'string', 'max:100'],
            'activo' => ['sometimes', 'required', 'boolean'],
            'correo_laboral' => ['sometimes', 'nullable', 'string', 'max:100'],
        ];
    }

    private function catalogRules(string $table, mixed $historial, string $column): array
    {
        $existingId = $historial instanceof HistorialTrabajador
            ? $historial->{$column}
            : null;

        return [
            'sometimes',
            'required',
            'integer',
            Rule::exists($table, 'id')->where(
                function (QueryBuilder $query) use ($existingId): void {
                    $query->where('activo', true);

                    if ($existingId !== null) {
                        $query->orWhere('id', $existingId);
                    }
                }
            ),
        ];
    }
}
