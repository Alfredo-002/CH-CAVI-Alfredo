<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateSancionRequest extends FormRequest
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
            'fecha' => ['sometimes', 'required', 'date'],
            'tipo' => ['sometimes', 'required', 'string', Rule::in(\App\Models\Sancion::TIPOS)],
            'motivo' => ['sometimes', 'required', 'string'],
            'adjunto' => ['sometimes', 'nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:5120'],
        ];
    }
}
