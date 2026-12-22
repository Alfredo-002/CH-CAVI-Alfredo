<?php

namespace App\Http\Requests;

use App\Models\Contrato;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreContratoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'trabajador_id' => ['required', 'integer', Rule::exists('trabajadors', 'id')->whereNull('deleted_at')],
            'tipo' => ['required', 'string', Rule::in(Contrato::TIPOS)],
            'fecha_registro' => ['required', 'date'],
            'documento' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:20480'],
            'fecha_inicio' => ['sometimes', 'nullable', 'date'],
            'fecha_termino' => ['nullable', 'date', 'after_or_equal:fecha_inicio'],
        ];
    }
}
