<?php

namespace App\Http\Resources;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin User */
class UserResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'email' => $this->email,
            'telefono' => $this->telefono,
            'activo' => $this->activo,
            'email_verificado' => $this->email_verified_at !== null,
            'rol' => $this->whenLoaded('role', fn () => [
                'id' => $this->role->id,
                'nombre' => $this->role->nombre,
            ]),
            'created_at' => $this->created_at?->timezone('America/Bogota')->toIso8601String(),
        ];
    }
}
