<?php

namespace App\Http\Requests\Solicitud;

use Illuminate\Foundation\Http\FormRequest;

class AsignarTecnicoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'tecnico_id' => ['required', 'integer', 'exists:users,id'],
            'motivo' => ['nullable', 'string', 'max:500'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'tecnico_id.required' => 'Debe seleccionar un técnico.',
            'tecnico_id.exists' => 'El técnico seleccionado no existe.',
        ];
    }
}
