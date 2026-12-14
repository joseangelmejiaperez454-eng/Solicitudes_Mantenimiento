<?php

namespace App\Http\Requests\Solicitud;

use Illuminate\Foundation\Http\FormRequest;

class CambiarEstadoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'estado' => ['required', 'string', 'exists:estados,slug'],
            'motivo' => ['nullable', 'string', 'max:1000'],
            'solucion' => ['nullable', 'string', 'max:5000'],
            'codigo_duplicada' => ['nullable', 'string', 'max:20'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'estado.required' => 'El nuevo estado es obligatorio.',
            'estado.exists' => 'El estado indicado no es válido.',
        ];
    }
}
