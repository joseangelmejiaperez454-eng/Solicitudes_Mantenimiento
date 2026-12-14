<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Solicitud extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'solicitudes';

    protected $fillable = [
        'codigo',
        'solicitante_id',
        'tecnico_id',
        'registrada_por_id',
        'categoria_id',
        'ubicacion_id',
        'prioridad_id',
        'prioridad_sugerida_id',
        'estado_id',
        'titulo',
        'descripcion',
        'solucion',
        'fecha_limite',
        'asignada_at',
        'resuelta_at',
        'cerrada_at',
        'calificacion',
        'comentario_calificacion',
        'alerta_por_vencer_at',
        'alerta_vencida_at',
    ];

    protected function casts(): array
    {
        return [
            'fecha_limite' => 'datetime',
            'asignada_at' => 'datetime',
            'resuelta_at' => 'datetime',
            'cerrada_at' => 'datetime',
            'alerta_por_vencer_at' => 'datetime',
            'alerta_vencida_at' => 'datetime',
            'calificacion' => 'integer',
        ];
    }

    public function solicitante(): BelongsTo
    {
        return $this->belongsTo(User::class, 'solicitante_id');
    }

    public function tecnico(): BelongsTo
    {
        return $this->belongsTo(User::class, 'tecnico_id');
    }

    public function registradaPor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'registrada_por_id');
    }

    public function categoria(): BelongsTo
    {
        return $this->belongsTo(Categoria::class, 'categoria_id');
    }

    public function ubicacion(): BelongsTo
    {
        return $this->belongsTo(Ubicacion::class, 'ubicacion_id');
    }

    public function prioridad(): BelongsTo
    {
        return $this->belongsTo(Prioridad::class, 'prioridad_id');
    }

    public function prioridadSugerida(): BelongsTo
    {
        return $this->belongsTo(Prioridad::class, 'prioridad_sugerida_id');
    }

    public function estado(): BelongsTo
    {
        return $this->belongsTo(Estado::class, 'estado_id');
    }

    public function comentarios(): HasMany
    {
        return $this->hasMany(Comentario::class, 'solicitud_id')->orderBy('created_at');
    }

    public function adjuntos(): HasMany
    {
        return $this->hasMany(Adjunto::class, 'solicitud_id');
    }

    public function historial(): HasMany
    {
        return $this->hasMany(HistorialSolicitud::class, 'solicitud_id')->orderByDesc('created_at');
    }

    public function estaVencida(): bool
    {
        if (! $this->relationLoaded('estado')) {
            $this->load('estado');
        }

        return ! $this->estado->es_final && $this->fecha_limite->isPast();
    }

    public function scopeNoFinalizadas(Builder $query): Builder
    {
        return $query->whereHas('estado', fn (Builder $q) => $q->where('es_final', false));
    }

    public function scopeVencidas(Builder $query): Builder
    {
        return $query->noFinalizadas()->where('fecha_limite', '<', now());
    }
}
