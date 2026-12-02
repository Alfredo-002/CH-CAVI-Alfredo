<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateTrabajadorRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     */
    public function rules(): array
    {
        return [
            'nt' => [
                'sometimes',
                'required',
                'string',
                'max:15',
                Rule::unique('trabajadors', 'nt')
                    ->ignore($this->route('trabajador')),
            ],

            'nombre' => [
                'sometimes',
                'required',
                'string',
                'max:100',
            ],

            'apellido_paterno' => [
                'sometimes',
                'required',
                'string',
                'max:100',
            ],

            'apellido_materno' => [
                'sometimes',
                'nullable',
                'string',
                'max:100',
            ],

            'sexo' => [
                'sometimes',
                'required',
                Rule::in([
                    'hombre',
                    'mujer',
                ]),
            ],

            'nss' => [
                'sometimes',
                'nullable',
                'string',
                'max:20',
            ],

            'curp' => [
                'sometimes',
                'required',
                'string',
                'size:18',
                Rule::unique('trabajadors', 'curp')
                    ->ignore($this->route('trabajador')),
            ],

            'rfc' => [
                'sometimes',
                'nullable',
                'string',
                'max:13',
            ],

            'fecha_nacimiento' => [
                'sometimes',
                'required',
                'date',
            ],

            /*
            |--------------------------------------------------------------------------
            | Lugar de nacimiento
            |--------------------------------------------------------------------------
            |
            | Ya no se utiliza lugar_nacimiento_id para las nuevas operaciones.
            | El lugar se captura como texto libre.
            |
            | Ejemplos:
            | Sombrerete, Zac.
            | Fresnillo, Zac.
            | Durango, Dgo.
            |
            */

            'lugar_nacimiento' => [
                'sometimes',
                'required',
                'string',
                'max:150',
            ],

            'tipo_sangre_id' => [
                'sometimes',
                'required',
                'integer',
                'exists:tipo_sangres,id',
            ],
        ];
    }

    /**
     * Custom validation messages.
     */
    public function messages(): array
    {
        return [
            'nt.required' => 'El número de trabajador es obligatorio.',
            'nt.max' => 'El número de trabajador no puede exceder 15 caracteres.',
            'nt.unique' => 'El número de trabajador ya está registrado.',

            'nombre.required' => 'El nombre es obligatorio.',
            'nombre.max' => 'El nombre no puede exceder 100 caracteres.',

            'apellido_paterno.required' => 'El apellido paterno es obligatorio.',
            'apellido_paterno.max' => 'El apellido paterno no puede exceder 100 caracteres.',

            'apellido_materno.max' => 'El apellido materno no puede exceder 100 caracteres.',

            'sexo.required' => 'El sexo es obligatorio.',
            'sexo.in' => 'El valor seleccionado para sexo no es válido.',

            'nss.max' => 'El NSS no puede exceder 20 caracteres.',

            'curp.required' => 'La CURP es obligatoria.',
            'curp.size' => 'La CURP debe contener exactamente 18 caracteres.',
            'curp.unique' => 'La CURP ya está registrada.',

            'rfc.max' => 'El RFC no puede exceder 13 caracteres.',

            'fecha_nacimiento.required' => 'La fecha de nacimiento es obligatoria.',
            'fecha_nacimiento.date' => 'La fecha de nacimiento no es válida.',

            'lugar_nacimiento.required' => 'El lugar de nacimiento es obligatorio.',
            'lugar_nacimiento.string' => 'El lugar de nacimiento debe ser texto.',
            'lugar_nacimiento.max' => 'El lugar de nacimiento no puede exceder 150 caracteres.',

            'tipo_sangre_id.required' => 'El tipo de sangre es obligatorio.',
            'tipo_sangre_id.integer' => 'El tipo de sangre seleccionado no es válido.',
            'tipo_sangre_id.exists' => 'El tipo de sangre seleccionado no existe.',
        ];
    }

    /**
     * Normalize values before validation.
     */
    protected function prepareForValidation(): void
    {
        $data = [];

        if ($this->has('nt')) {
            $data['nt'] = is_string($this->nt)
                ? trim($this->nt)
                : $this->nt;
        }

        if ($this->has('nombre')) {
            $data['nombre'] = is_string($this->nombre)
                ? trim($this->nombre)
                : $this->nombre;
        }

        if ($this->has('apellido_paterno')) {
            $data['apellido_paterno'] = is_string($this->apellido_paterno)
                ? trim($this->apellido_paterno)
                : $this->apellido_paterno;
        }

        if ($this->has('apellido_materno')) {
            $data['apellido_materno'] = is_string($this->apellido_materno)
                ? trim($this->apellido_materno)
                : $this->apellido_materno;
        }

        if ($this->has('nss')) {
            $data['nss'] = is_string($this->nss)
                ? trim($this->nss)
                : $this->nss;
        }

        if ($this->has('curp')) {
            $data['curp'] = is_string($this->curp)
                ? strtoupper(trim($this->curp))
                : $this->curp;
        }

        if ($this->has('rfc')) {
            $data['rfc'] = is_string($this->rfc)
                ? strtoupper(trim($this->rfc))
                : $this->rfc;
        }

        if ($this->has('lugar_nacimiento')) {
            $data['lugar_nacimiento'] = is_string($this->lugar_nacimiento)
                ? trim($this->lugar_nacimiento)
                : $this->lugar_nacimiento;
        }

        $this->merge($data);
    }
}