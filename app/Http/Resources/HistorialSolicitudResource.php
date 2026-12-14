<?php

namespace App\Http\Resources;

use App\Models\HistorialSolicitud;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin HistorialSolicitud */
class HistorialSolicitudResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'solicitud_id' => $this->solicitud_id,
            'solicitud' => $this->whenLoaded('solicitud', fn () => [
                'id' => $this->solicitud->id,
                'codigo' => $this->solicitud->codigo,
                'titulo' => $this->solicitud->titulo,
            ]),
            'usuario' => $this->whenLoaded('user', fn () => $this->user ? [
                'id' => $this->user->id,
                'name' => $this->user->name,
            ] : ['id' => null, 'name' => 'Sistema']),
            'evento' => $this->evento,
            'valor_anterior' => $this->valor_anterior,
            'valor_nuevo' => $this->valor_nuevo,
            'nota' => $this->nota,
            'created_at' => $this->created_at?->timezone('America/Bogota')->toIso8601String(),
        ];
    }
}
