<?php

namespace App\Http\Requests;

use App\Models\Vacacion;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Carbon;

class UpdateVacacionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'trabajador_id' => ['sometimes', 'required', 'integer', 'exists:trabajadors,id'],
            'fecha_inicio' => ['sometimes', 'required', 'date'],
            'fecha_fin' => ['sometimes', 'required', 'date'],
            'tipo' => ['sometimes', 'required', 'string', 'max:50'],
            'fecha_considerada' => ['sometimes', 'nullable', 'date'],
            'anios_considerados' => ['sometimes', 'nullable', 'integer', 'min:0', 'max:65535'],
            'dias_autorizados' => ['sometimes', 'integer', 'min:1', 'max:65535'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            if ($validator->errors()->has('fecha_inicio') || $validator->errors()->has('fecha_fin')) {
                return;
            }

            $vacacion = $this->route('vacacion');
            if (! $vacacion instanceof Vacacion) {
                return;
            }

            $fechaInicio = $this->input(
                'fecha_inicio',
                $vacacion->fecha_inicio->toDateString(),
            );
            $fechaFin = $this->input(
                'fecha_fin',
                $vacacion->fecha_fin->toDateString(),
            );

            if (Carbon::parse($fechaFin)->lt(Carbon::parse($fechaInicio))) {
                $validator->errors()->add(
                    'fecha_fin',
                    'La fecha fin debe ser igual o posterior a la fecha inicio.',
                );
            }
        });
    }
}
