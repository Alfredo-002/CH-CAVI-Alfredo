<?php

namespace App\Http\Requests;

use App\Models\Incapacidad;
use Illuminate\Foundation\Http\FormRequest;

class StoreIncapacidadRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('create', Incapacidad::class) ?? false;
    }

    public function rules(): array
    {
        return [
            'trabajador_id' => ['required', 'integer', 'exists:trabajadors,id'],
            'tipo' => ['required', 'string', 'max:50'],
            'fecha_inicio' => ['required', 'date', 'before_or_equal:today'],
            'fecha_termino' => ['required', 'date', 'after_or_equal:fecha_inicio'],
        ];
    }
}
