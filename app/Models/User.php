<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable implements MustVerifyEmail
{
    /** @use HasFactory<UserFactory> */
    use HasApiTokens, HasFactory, Notifiable;

    protected $fillable = [
        'role_id',
        'name',
        'email',
        'password',
        'telefono',
        'activo',
        'email_verified_at',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'activo' => 'boolean',
        ];
    }

    public function role(): BelongsTo
    {
        return $this->belongsTo(Role::class, 'role_id');
    }

    public function solicitudesCreadas(): HasMany
    {
        return $this->hasMany(Solicitud::class, 'solicitante_id');
    }

    public function solicitudesAsignadas(): HasMany
    {
        return $this->hasMany(Solicitud::class, 'tecnico_id');
    }

    public function solicitudesRegistradas(): HasMany
    {
        return $this->hasMany(Solicitud::class, 'registrada_por_id');
    }

    public function comentarios(): HasMany
    {
        return $this->hasMany(Comentario::class, 'user_id');
    }

    public function tieneRol(string ...$roles): bool
    {
        $nombreRol = $this->role?->nombre;

        return $nombreRol !== null && in_array($nombreRol, $roles, true);
    }

    public function esSolicitante(): bool
    {
        return $this->tieneRol(Role::SOLICITANTE);
    }

    public function esTecnico(): bool
    {
        return $this->tieneRol(Role::TECNICO);
    }

    public function esSupervisor(): bool
    {
        return $this->tieneRol(Role::SUPERVISOR);
    }

    public function esAdministrador(): bool
    {
        return $this->tieneRol(Role::ADMINISTRADOR);
    }
}
