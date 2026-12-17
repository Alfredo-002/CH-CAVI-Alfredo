<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreVacacionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'trabajador_id' => ['required', 'integer', 'exists:trabajadors,id'],
            'fecha_inicio' => ['required', 'date'],
            'fecha_fin' => ['required', 'date', 'after_or_equal:fecha_inicio'],
            'tipo' => ['required', 'string', 'max:50'],
            'fecha_considerada' => ['sometimes', 'nullable', 'date'],
            'anios_considerados' => ['sometimes', 'nullable', 'integer', 'min:0', 'max:65535'],
            'dias_autorizados' => ['sometimes', 'integer', 'min:1', 'max:65535'],
        ];
    }
}
