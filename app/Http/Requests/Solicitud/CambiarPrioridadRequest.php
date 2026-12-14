<?php

namespace App\Http\Requests\Solicitud;

use Illuminate\Foundation\Http\FormRequest;

class CambiarPrioridadRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'prioridad_id' => ['required', 'integer', 'exists:prioridades,id'],
            'motivo' => ['nullable', 'string', 'max:500'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'prioridad_id.required' => 'Debe seleccionar una prioridad.',
            'prioridad_id.exists' => 'La prioridad seleccionada no existe.',
        ];
    }
}
