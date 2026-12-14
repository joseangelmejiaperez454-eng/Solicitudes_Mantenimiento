<?php

namespace App\Http\Resources;

use App\Models\Comentario;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Comentario */
class ComentarioResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'contenido' => $this->contenido,
            'es_interno' => $this->es_interno,
            'autor' => $this->whenLoaded('user', fn () => [
                'id' => $this->user->id,
                'name' => $this->user->name,
            ]),
            'adjuntos' => $this->whenLoaded('adjuntos', fn () => $this->adjuntos->map(fn ($adj) => [
                'id' => $adj->id,
                'nombre_original' => $adj->nombre_original,
                'mime_type' => $adj->mime_type,
                'tamano' => $adj->tamano,
            ])),
            'created_at' => $this->created_at?->timezone('America/Bogota')->toIso8601String(),
        ];
    }
}
