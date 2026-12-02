<?php

namespace App\Http\Requests;

use App\Models\Incapacidad;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Carbon;

class UpdateIncapacidadRequest extends FormRequest
{
    public function authorize(): bool
    {
        $incapacidad = $this->route('incapacidad');

        return $incapacidad instanceof Incapacidad
            && ($this->user()?->can('update', $incapacidad) ?? false);
    }

    public function rules(): array
    {
        return [
            'trabajador_id' => ['sometimes', 'required', 'integer', 'exists:trabajadors,id'],
            'tipo' => ['sometimes', 'required', 'string', 'max:50'],
            'fecha_inicio' => ['sometimes', 'required', 'date', 'before_or_equal:today'],
            'fecha_termino' => ['sometimes', 'required', 'date'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            $incapacidad = $this->route('incapacidad');
            $inicio = $this->input('fecha_inicio')
                ?? ($incapacidad instanceof Incapacidad ? $incapacidad->fecha_inicio?->toDateString() : null);
            $termino = $this->input('fecha_termino')
                ?? ($incapacidad instanceof Incapacidad ? $incapacidad->fecha_termino?->toDateString() : null);

            if (
                is_string($inicio)
                && is_string($termino)
                && Carbon::hasFormat($inicio, 'Y-m-d')
                && Carbon::hasFormat($termino, 'Y-m-d')
                && Carbon::parse($termino)->lt(Carbon::parse($inicio))
            ) {
                $validator->errors()->add('fecha_termino', 'La fecha de término debe ser igual o posterior a la fecha de inicio.');
            }
        });
    }
}
