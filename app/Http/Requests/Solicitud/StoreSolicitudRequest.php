<?php

namespace App\Http\Requests\Solicitud;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreSolicitudRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'titulo' => ['required', 'string', 'max:120'],
            'descripcion' => ['required', 'string', 'min:20'],
            'categoria_id' => ['required', 'integer', Rule::exists('categorias', 'id')->where('activa', true)],
            'ubicacion_id' => ['required', 'integer', Rule::exists('ubicaciones', 'id')->where('activa', true)],
            'prioridad_sugerida_id' => ['nullable', 'integer', Rule::exists('prioridades', 'id')->where('activa', true)],
            'prioridad_id' => ['nullable', 'integer', Rule::exists('prioridades', 'id')->where('activa', true)],
            'solicitante_id' => ['nullable', 'integer', 'exists:users,id'],
            'adjuntos' => ['nullable', 'array', 'max:3'],
            'adjuntos.*' => ['file', 'mimes:jpg,jpeg,png,pdf', 'max:5120'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'titulo.required' => 'El título es obligatorio.',
            'titulo.max' => 'El título no puede superar los 120 caracteres.',
            'descripcion.required' => 'La descripción es obligatoria.',
            'descripcion.min' => 'La descripción debe tener al menos 20 caracteres.',
            'categoria_id.required' => 'La categoría es obligatoria.',
            'categoria_id.exists' => 'La categoría seleccionada no existe o no está activa.',
            'ubicacion_id.required' => 'La ubicación es obligatoria.',
            'ubicacion_id.exists' => 'La ubicación seleccionada no existe o no está activa.',
            'adjuntos.max' => 'Solo se permiten como máximo 3 archivos adjuntos.',
            'adjuntos.*.mimes' => 'Los archivos adjuntos solo pueden ser jpg, png o pdf.',
            'adjuntos.*.max' => 'Cada archivo adjunto no puede superar los 5 MB.',
        ];
    }
}
