<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreSancionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'trabajador_id' => [
                'required',
                'integer',
                Rule::exists('trabajadors', 'id')->whereNull('deleted_at'),
            ],
            'fecha' => ['required', 'date'],
            'tipo' => ['required', 'string', Rule::in(\App\Models\Sancion::TIPOS)],
            'motivo' => ['required', 'string'],
            'adjunto' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:5120'],
        ];
    }
}
