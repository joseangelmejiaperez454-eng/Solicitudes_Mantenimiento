<?php

namespace App\Http\Requests\Solicitud;

use Illuminate\Foundation\Http\FormRequest;

class StoreComentarioRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'contenido' => ['required', 'string', 'min:1', 'max:3000'],
            'es_interno' => ['sometimes', 'boolean'],
            'adjuntos' => ['nullable', 'array', 'max:3'],
            'adjuntos.*' => ['file', 'mimes:jpg,jpeg,png,pdf', 'max:5120'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'contenido.required' => 'El contenido del comentario es obligatorio.',
            'adjuntos.max' => 'Solo se permiten como máximo 3 archivos adjuntos.',
            'adjuntos.*.mimes' => 'Los archivos adjuntos solo pueden ser jpg, png o pdf.',
            'adjuntos.*.max' => 'Cada archivo adjunto no puede superar los 5 MB.',
        ];
    }
}
