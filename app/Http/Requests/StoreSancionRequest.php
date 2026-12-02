<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreSancionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'trabajador_id' => ['required', 'integer', 'exists:trabajadors,id'],
            'fecha' => ['required', 'date'],
            'tipo' => ['required', 'string', 'max:50'],
            'motivo' => ['required', 'string'],
            'adjunto' => ['nullable', 'string'],
        ];
    }
}
