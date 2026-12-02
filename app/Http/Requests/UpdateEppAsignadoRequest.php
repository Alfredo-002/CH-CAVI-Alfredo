<?php

namespace App\Http\Requests;

use App\Models\EppAsignado;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class UpdateEppAsignadoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'trabajador_id' => ['sometimes', 'required', 'integer', 'exists:trabajadors,id'],
            'equipo_epp_id' => ['sometimes', 'required', 'integer', 'exists:equipos_seguridad,id'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            $assignment = $this->route('eppAsignado');

            if (! $assignment instanceof EppAsignado || $validator->errors()->isNotEmpty()) {
                return;
            }

            $workerId = $this->input('trabajador_id', $assignment->trabajador_id);
            $equipmentId = $this->input('equipo_epp_id', $assignment->equipo_epp_id);

            $duplicate = EppAsignado::query()
                ->where('trabajador_id', $workerId)
                ->where('equipo_epp_id', $equipmentId)
                ->where('id', '!=', $assignment->id)
                ->exists();

            if ($duplicate) {
                $validator->errors()->add('equipo_epp_id', 'Este EPP ya está asignado a este trabajador.');
            }
        });
    }
}
