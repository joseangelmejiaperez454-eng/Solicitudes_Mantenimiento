<?php

namespace App\Http\Resources;

use App\Models\Solicitud;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Solicitud */
class SolicitudResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        $usuario = $request->user();

        return [
            'id' => $this->id,
            'codigo' => $this->codigo,
            'titulo' => $this->titulo,
            'descripcion' => $this->descripcion,
            'solucion' => $this->solucion,
            'vencida' => $this->estaVencida(),
            'fecha_limite' => $this->fecha_limite?->timezone('America/Bogota')->toIso8601String(),
            'asignada_at' => $this->asignada_at?->timezone('America/Bogota')->toIso8601String(),
            'resuelta_at' => $this->resuelta_at?->timezone('America/Bogota')->toIso8601String(),
            'cerrada_at' => $this->cerrada_at?->timezone('America/Bogota')->toIso8601String(),
            'calificacion' => $this->calificacion,
            'comentario_calificacion' => $this->comentario_calificacion,
            'solicitante' => $this->whenLoaded('solicitante', fn () => [
                'id' => $this->solicitante->id,
                'name' => $this->solicitante->name,
                'email' => $this->solicitante->email,
            ]),
            'tecnico' => $this->whenLoaded('tecnico', fn () => $this->tecnico ? [
                'id' => $this->tecnico->id,
                'name' => $this->tecnico->name,
            ] : null),
            'registrada_por' => $this->whenLoaded('registradaPor', fn () => $this->registradaPor ? [
                'id' => $this->registradaPor->id,
                'name' => $this->registradaPor->name,
            ] : null),
            'categoria' => $this->whenLoaded('categoria', fn () => [
                'id' => $this->categoria->id,
                'nombre' => $this->categoria->nombre,
            ]),
            'ubicacion' => $this->whenLoaded('ubicacion', fn () => [
                'id' => $this->ubicacion->id,
                'nombre' => $this->ubicacion->nombre,
                'parent_id' => $this->ubicacion->parent_id,
            ]),
            'prioridad' => $this->whenLoaded('prioridad', fn () => [
                'id' => $this->prioridad->id,
                'nombre' => $this->prioridad->nombre,
                'nivel' => $this->prioridad->nivel,
                'horas_limite' => $this->prioridad->horas_limite,
            ]),
            'prioridad_sugerida' => $this->whenLoaded('prioridadSugerida', fn () => $this->prioridadSugerida ? [
                'id' => $this->prioridadSugerida->id,
                'nombre' => $this->prioridadSugerida->nombre,
            ] : null),
            'estado' => $this->whenLoaded('estado', fn () => [
                'id' => $this->estado->id,
                'nombre' => $this->estado->nombre,
                'slug' => $this->estado->slug,
                'es_final' => $this->estado->es_final,
            ]),
            'adjuntos' => $this->whenLoaded('adjuntos', fn () => $this->adjuntos->map(fn ($adj) => [
                'id' => $adj->id,
                'nombre_original' => $adj->nombre_original,
                'mime_type' => $adj->mime_type,
                'tamano' => $adj->tamano,
            ])),
            'comentarios' => $this->whenLoaded('comentarios', function () use ($usuario) {
                $comentarios = $this->comentarios;
                if ($usuario && $usuario->esSolicitante()) {
                    $comentarios = $comentarios->where('es_interno', false)->values();
                }

                return ComentarioResource::collection($comentarios);
            }),
            'historial' => HistorialSolicitudResource::collection($this->whenLoaded('historial')),
            'created_at' => $this->created_at?->timezone('America/Bogota')->toIso8601String(),
            'updated_at' => $this->updated_at?->timezone('America/Bogota')->toIso8601String(),
        ];
    }
}
