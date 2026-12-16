<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateCursoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'trabajador_id' => [
                'sometimes',
                'required',
                'integer',
                Rule::exists('trabajadors', 'id')->whereNull('deleted_at'),
            ],
            'curso_catalogo_id' => [
                'sometimes',
                'required',
                'integer',
                Rule::exists('catalogo_cursos', 'id'),
            ],
        ];
    }
}
