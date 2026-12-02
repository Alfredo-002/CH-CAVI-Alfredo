<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateSancionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'trabajador_id' => ['sometimes', 'required', 'integer', 'exists:trabajadors,id'],
            'fecha' => ['sometimes', 'required', 'date'],
            'tipo' => ['sometimes', 'required', 'string', 'max:50'],
            'motivo' => ['sometimes', 'required', 'string'],
            'adjunto' => ['sometimes', 'nullable', 'string'],
        ];
    }
}
